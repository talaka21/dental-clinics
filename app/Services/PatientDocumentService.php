<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatientDocumentService
{
    public function recordConsent(string $tenantId, string $patientId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $patientId, $data, $actorUserId) {
            $patientExists = DB::table('patient')
                ->where('id', $patientId)
                ->where('tenant_id', $tenantId)
                ->exists();

            if (! $patientExists) {
                throw ValidationException::withMessages(['patient_id' => 'Patient not found.']);
            }

            if (! empty($data['related_treatment_plan_id'])) {
                $planExists = DB::table('treatment_plan')
                    ->where('id', $data['related_treatment_plan_id'])
                    ->where('tenant_id', $tenantId)
                    ->where('patient_id', $patientId)
                    ->exists();
                if (! $planExists) {
                    throw ValidationException::withMessages(['related_treatment_plan_id' => 'Invalid treatment plan.']);
                }
            }

            if (! empty($data['document_id'])) {
                $docExists = DB::table('patient_document')
                    ->where('id', $data['document_id'])
                    ->where('tenant_id', $tenantId)
                    ->where('patient_id', $patientId)
                    ->exists();
                if (! $docExists) {
                    throw ValidationException::withMessages(['document_id' => 'Invalid patient document.']);
                }
            }

            $id = (string) Str::uuid();
            $now = now();

            DB::table('patient_consent')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'patient_id' => $patientId,
                'consent_type' => $data['consent_type'],
                'related_treatment_plan_id' => $data['related_treatment_plan_id'] ?? null,
                'method' => $data['method'],
                'document_id' => $data['document_id'] ?? null,
                'consented_at' => $now,
                'consented_by' => $actorUserId,
                'revoked_at' => null,
            ]);

            $this->audit($tenantId, $actorUserId, 'patient_consent', $id, 'create', [
                'patient_id' => $patientId,
                'consent_type' => $data['consent_type'],
                'method' => $data['method'],
            ]);

            return $id;
        });
    }

    public function revokeConsent(string $tenantId, string $patientId, string $consentId, string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $patientId, $consentId, $actorUserId) {
            $consent = DB::table('patient_consent')
                ->where('id', $consentId)
                ->where('tenant_id', $tenantId)
                ->where('patient_id', $patientId)
                ->lockForUpdate()
                ->first();

            if (! $consent || $consent->revoked_at !== null) {
                throw ValidationException::withMessages(['consent' => 'Consent not found or already revoked.']);
            }

            $now = now();
            DB::table('patient_consent')->where('id', $consentId)->update(['revoked_at' => $now]);

            $this->audit($tenantId, $actorUserId, 'patient_consent', $consentId, 'revoke', [
                'revoked_at' => $now->toDateTimeString(),
            ]);
        });
    }

    public function uploadDocument(string $tenantId, string $patientId, UploadedFile $file, string $documentType, string $actorUserId): array
    {
        return DB::transaction(function () use ($tenantId, $patientId, $file, $documentType, $actorUserId) {
            $patientExists = DB::table('patient')
                ->where('id', $patientId)
                ->where('tenant_id', $tenantId)
                ->exists();

            if (! $patientExists) {
                throw ValidationException::withMessages(['patient_id' => 'Patient not found.']);
            }

            $sizeBytes = $file->getSize();

            // فحص حد التخزين للعيادة (tenant_feature: file_storage)
            $this->assertStorageLimit($tenantId, $sizeBytes);

            $fileId = (string) Str::uuid();
            $docId = (string) Str::uuid();
            $now = now();

            $storageKey = "tenants/{$tenantId}/patients/{$patientId}/{$fileId}_" . $file->getClientOriginalName();
            Storage::disk('local')->put($storageKey, file_get_contents($file->getRealPath()));

            DB::table('file_object')->insert([
                'id' => $fileId,
                'tenant_id' => $tenantId,
                'storage_key' => $storageKey,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'size_bytes' => $sizeBytes,
                'checksum' => hash_file('sha256', $file->getRealPath()),
                'uploaded_by' => $actorUserId,
                'created_at' => $now,
            ]);

            DB::table('patient_document')->insert([
                'id' => $docId,
                'tenant_id' => $tenantId,
                'patient_id' => $patientId,
                'file_id' => $fileId,
                'document_type' => $documentType,
                'uploaded_by' => $actorUserId,
                'uploaded_at' => $now,
            ]);

            // UC110: تسجيل استخدام ميزة التخزين في usage_record
            // $feature = DB::table('feature')->where('code', 'file_storage')->first();
            // if ($feature) {
            //     DB::table('usage_record')->insert([
            //         'id' => (string) Str::uuid(),
            //         'tenant_id' => $tenantId,
            //         'feature_id' => $feature->id,
            //         'period_start' => $now->copy()->startOfMonth()->toDateString(),
            //         'period_end' => $now->copy()->endOfMonth()->toDateString(),
            //         'quantity' => round($sizeBytes / (1024 * 1024), 4), // بالميغابايت
            //         'created_at' => $now,
            //     ]);
            // }

            $this->audit($tenantId, $actorUserId, 'patient_document', $docId, 'upload', [
                'patient_id' => $patientId,
                'document_type' => $documentType,
                'file_id' => $fileId,
                'size_bytes' => $sizeBytes,
            ]);

            return ['document_id' => $docId, 'file_id' => $fileId];
        });
    }

    private function assertStorageLimit(string $tenantId, int $newFileBytes): void
    {
        $feature = DB::table('feature')->where('code', 'file_storage')->first();
        if (! $feature) {
            return;
        }

        $tf = DB::table('tenant_feature')
            ->where('tenant_id', $tenantId)
            ->where('feature_id', $feature->id)
            ->lockForUpdate()
            ->first();

        if ($tf && $tf->limit_value !== null) {
            // limit_value بالميغابايت أو الغيغابايت حسب الإعداد (نحسب بالميغابايت كافتراضي)
            $usedBytes = (int) DB::table('file_object')->where('tenant_id', $tenantId)->sum('size_bytes');
            $limitBytes = (float) $tf->limit_value * 1024 * 1024;

            if (($usedBytes + $newFileBytes) > $limitBytes) {
                throw ValidationException::withMessages(['file' => 'Tenant file storage limit exceeded.']);
            }
        }
    }

    private function audit(string $tenantId, ?string $userId, string $entityType, string $entityId, string $action, array $new): void
    {
        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'tenant',
            'user_id' => $userId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'new_values' => json_encode($new),
            'created_at' => now(),
        ]);
    }
}
