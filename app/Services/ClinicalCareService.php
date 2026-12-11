<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClinicalCareService
{
    public function __construct(private ClinicalPatientService $clinicalPatient) {}

    // --- 1. الملاحظات السريرية وتوقيعها وتعديلها (US-DEN-16) ---
    public function createClinicalNote(string $tenantId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId) {
            $provider = $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);
            $this->assertPatientInTenant($tenantId, $data['patient_id']);

            if (! empty($data['appointment_id'])) {
                $apptValid = DB::table('appointment')
                    ->where('id', $data['appointment_id'])
                    ->where('tenant_id', $tenantId)
                    ->where('patient_id', $data['patient_id'])
                    ->exists();
                if (! $apptValid) {
                    throw ValidationException::withMessages(['appointment_id' => 'Appointment does not belong to this patient.']);
                }
            }

            $id = (string) Str::uuid();
            $now = now();

            DB::table('clinical_note')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'patient_id' => $data['patient_id'],
                'appointment_id' => $data['appointment_id'] ?? null,
                'provider_id' => $provider->id,
                'note_type' => $data['note_type'] ?? 'soap',
                'subjective' => $data['subjective'] ?? null,
                'objective' => $data['objective'] ?? null,
                'assessment' => $data['assessment'] ?? null,
                'plan' => $data['plan'] ?? null,
                'status' => 'draft',
                'signed_by' => null,
                'signed_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // US-DEN-16 Scenario 4: إخفاء النصوص الطبية في audit_log
            $this->audit($tenantId, $actorUserId, 'clinical_note', $id, 'create', [
                'patient_id' => $data['patient_id'],
                'status' => 'draft',
                'content' => '[MASKED]',
            ]);

            return $id;
        });
    }

    public function updateDraftNote(string $tenantId, string $noteId, array $data, string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $noteId, $data, $actorUserId) {
            $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);

            $note = DB::table('clinical_note')->where('id', $noteId)->where('tenant_id', $tenantId)->lockForUpdate()->first();
            if (! $note) {
                throw ValidationException::withMessages(['note' => 'Clinical note not found.']);
            }
            if ($note->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Signed notes cannot be edited directly; use amendment instead.']);
            }

            $updates = array_intersect_key($data, array_flip(['subjective', 'objective', 'assessment', 'plan', 'note_type']));
            $updates['updated_at'] = now();

            DB::table('clinical_note')->where('id', $noteId)->update($updates);

            $this->audit($tenantId, $actorUserId, 'clinical_note', $noteId, 'update', ['content' => '[MASKED]']);
        });
    }

    public function signClinicalNote(string $tenantId, string $noteId, string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $noteId, $actorUserId) {
            $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);

            $note = DB::table('clinical_note')->where('id', $noteId)->where('tenant_id', $tenantId)->lockForUpdate()->first();
            if (! $note || $note->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Only draft clinical notes can be signed.']);
            }

            $now = now();
            DB::table('clinical_note')->where('id', $noteId)->update([
                'status' => 'signed',
                'signed_by' => $actorUserId,
                'signed_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit($tenantId, $actorUserId, 'clinical_note', $noteId, 'sign', [
                'status' => 'signed',
                'signed_at' => $now->toDateTimeString(),
            ]);
        });
    }

    public function amendClinicalNote(string $tenantId, string $noteId, array $data, string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $noteId, $data, $actorUserId) {
            $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);

            $note = DB::table('clinical_note')->where('id', $noteId)->where('tenant_id', $tenantId)->lockForUpdate()->first();
            if (! $note || ! in_array($note->status, ['signed', 'amended'], true)) {
                throw ValidationException::withMessages(['status' => 'Only signed or amended clinical notes can be amended.']);
            }

            $now = now();
            $versionCount = DB::table('clinical_note_version')->where('clinical_note_id', $noteId)->count();

            // حفظ النسخة السابقة في clinical_note_version (US-DEN-16 Scenario 3)
            DB::table('clinical_note_version')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'clinical_note_id' => $noteId,
                'version_number' => $versionCount + 1,
                'subjective' => $note->subjective,
                'objective' => $note->objective,
                'assessment' => $note->assessment,
                'plan' => $note->plan,
                'amended_by' => $actorUserId,
                'amended_at' => $now,
            ]);

            DB::table('clinical_note')->where('id', $noteId)->update([
                'subjective' => $data['subjective'] ?? $note->subjective,
                'objective' => $data['objective'] ?? $note->objective,
                'assessment' => $data['assessment'] ?? $note->assessment,
                'plan' => $data['plan'] ?? $note->plan,
                'status' => 'amended',
                'updated_at' => $now,
            ]);

            $this->audit($tenantId, $actorUserId, 'clinical_note', $noteId, 'amend', [
                'version_saved' => $versionCount + 1,
                'content' => '[MASKED]',
            ]);
        });
    }

    // --- 2. الإجراءات المنفّذة (US-DEN-17) ---
    public function recordPerformedProcedure(string $tenantId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId) {
            $provider = $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);
            $this->assertPatientInTenant($tenantId, $data['patient_id']);

            $proc = DB::table('procedure_catalog')
                ->where('id', $data['procedure_id'])
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->first();

            if (! $proc) {
                throw ValidationException::withMessages(['procedure_id' => 'Active procedure not found in catalog.']);
            }

            $feeCharged = round((float) $data['fee_charged'], 2);

            // US-DEN-17 Scenario 6 & C-13: إذا كان default_fee محدداً واختلف عنه السعر، يجب كتابة سبب
            if ($proc->default_fee !== null && round((float) $proc->default_fee, 2) !== $feeCharged) {
                if (empty($data['fee_override_reason'])) {
                    throw ValidationException::withMessages([
                        'fee_override_reason' => 'A written fee_override_reason is required when fee_charged differs from default_fee.',
                    ]);
                }
            }

            $status = $data['status'] ?? 'completed';
            $now = now();
            $id = (string) Str::uuid();

            DB::table('performed_procedure')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'patient_id' => $data['patient_id'],
                'provider_id' => $provider->id,
                'appointment_id' => $data['appointment_id'] ?? null,
                'treatment_plan_step_id' => $data['treatment_plan_step_id'] ?? null,
                'procedure_id' => $proc->id,
                'clinical_note_id' => $data['clinical_note_id'] ?? null,
                'tooth_number' => $data['tooth_number'] ?? null,
                'surfaces' => $data['surfaces'] ?? null,
                'fee_charged' => $feeCharged,
                'status' => $status,
                'completed_at' => $status === 'completed' ? $now : null,
                'created_at' => $now,
                'fee_override_reason' => $data['fee_override_reason'] ?? null,
            ]);

            // تحديث خطوة الخطة العلاجية المرتبطة في نفس المعاملة (US-DEN-17 Scenario 2)
            if (! empty($data['treatment_plan_step_id'])) {
                DB::table('treatment_plan_step')
                    ->where('id', $data['treatment_plan_step_id'])
                    ->where('tenant_id', $tenantId)
                    ->update(['status' => $status === 'completed' ? 'completed' : 'in_progress']);
            }

            $this->audit($tenantId, $actorUserId, 'performed_procedure', $id, 'create', [
                'patient_id' => $data['patient_id'],
                'procedure_id' => $proc->id,
                'fee_charged' => $feeCharged,
                'status' => $status,
            ]);

            return $id;
        });
    }

    // --- 3. الأشعة ومراجعتها (US-DEN-20, 21) ---
    public function uploadXray(string $tenantId, array $data, UploadedFile $file, string $actorUserId): array
    {
        return DB::transaction(function () use ($tenantId, $data, $file, $actorUserId) {
            $provider = $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);
            $this->assertPatientInTenant($tenantId, $data['patient_id']);
            $fileId = $this->storeClinicalFile($tenantId, $data['patient_id'], 'xrays', $file, $actorUserId);
            $xrayId = (string) Str::uuid();
            $now = now();
            DB::table('xray_image')->insert([
                'id' => $xrayId,
                'tenant_id' => $tenantId,
                'patient_id' => $data['patient_id'],
                'appointment_id' => $data['appointment_id'] ?? null,
                'provider_id' => $provider->id,
                'clinical_note_id' => $data['clinical_note_id'] ?? null,
                'file_id' => $fileId,
                'xray_type' => $data['xray_type'],
                'captured_at' => $data['captured_at'] ?? $now,
                'analysis_status' => 'not_requested',
                'analysis_result' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_notes' => null,
                'created_at' => $now,
            ]);
            $this->audit($tenantId, $actorUserId, 'xray_image', $xrayId, 'upload', [
                'patient_id' => $data['patient_id'],
                'xray_type' => $data['xray_type'],
                'file_id' => $fileId,
            ]);
            return ['xray_id' => $xrayId, 'file_id' => $fileId];
        });
    }
    public function reviewXray(string $tenantId, string $xrayId, string $reviewNotes, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $xrayId, $reviewNotes, $actorUserId) {
            $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);
            $xray = DB::table('xray_image')->where('id', $xrayId)->where('tenant_id', $tenantId)->first();
            if (! $xray) {
                throw ValidationException::withMessages(['xray' => 'X-ray image not found.']);
            }
            $reviewId = (string) Str::uuid();
            $now = now();
            // US-DEN-21 Scenario 2: إضافة سجل في xray_review دون المساس بـ analysis_status أو analysis_result
            DB::table('xray_review')->insert([
                'id' => $reviewId,
                'tenant_id' => $tenantId,
                'xray_image_id' => $xrayId,
                'reviewed_by' => $actorUserId,
                'reviewed_at' => $now,
                'review_notes' => $reviewNotes,
            ]);
            $this->audit($tenantId, $actorUserId, 'xray_review', $reviewId, 'create', [
                'xray_image_id' => $xrayId,
            ]);
            return $reviewId;
        });
    }
    // --- 4. الملاحظات الصوتية ومراجعتها (US-DEN-22, 23) ---
    public function uploadVoiceNote(string $tenantId, array $data, UploadedFile $file, string $actorUserId): array
    {
        return DB::transaction(function () use ($tenantId, $data, $file, $actorUserId) {
            $provider = $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);
            $this->assertPatientInTenant($tenantId, $data['patient_id']);
            $fileId = $this->storeClinicalFile($tenantId, $data['patient_id'], 'voice_notes', $file, $actorUserId);
            $voiceId = (string) Str::uuid();
            $now = now();
            // US-DEN-22 Scenario 3: مرفق صوتي فقط بدون تفريغ نصي تلقائي
            DB::table('voice_note')->insert([
                'id' => $voiceId,
                'tenant_id' => $tenantId,
                'patient_id' => $data['patient_id'],
                'appointment_id' => $data['appointment_id'] ?? null,
                'provider_id' => $provider->id,
                'clinical_note_id' => $data['clinical_note_id'] ?? null,
                'audio_file_id' => $fileId,
                'transcript' => null,
                'parsed_result' => null,
                'status' => 'pending',
                'confirmed_by' => null,
                'confirmed_at' => null,
                'created_at' => $now,
            ]);
            $this->audit($tenantId, $actorUserId, 'voice_note', $voiceId, 'create', [
                'patient_id' => $data['patient_id'],
                'file_id' => $fileId,
            ]);
            return ['voice_note_id' => $voiceId, 'file_id' => $fileId];
        });
    }
    public function confirmVoiceNote(string $tenantId, string $voiceId, string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $voiceId, $actorUserId) {
            $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);
            $voice = DB::table('voice_note')->where('id', $voiceId)->where('tenant_id', $tenantId)->lockForUpdate()->first();
            if (! $voice || $voice->status === 'confirmed') {
                throw ValidationException::withMessages(['voice_note' => 'Voice note not found or already confirmed.']);
            }
            $now = now();
            DB::table('voice_note')->where('id', $voiceId)->update([
                'status' => 'confirmed',
                'confirmed_by' => $actorUserId,
                'confirmed_at' => $now,
            ]);
            $this->audit($tenantId, $actorUserId, 'voice_note', $voiceId, 'confirm', [
                'status' => 'confirmed',
                'confirmed_at' => $now->toDateTimeString(),
            ]);
        });
    }
    private function storeClinicalFile(string $tenantId, string $patientId, string $folder, UploadedFile $file, string $actorUserId): string
    {
        $sizeBytes = $file->getSize();
        $feature = DB::table('feature')->where('code', 'file_storage')->first();
        if ($feature) {
            $tf = DB::table('tenant_feature')
                ->where('tenant_id', $tenantId)
                ->where('feature_id', $feature->id)
                ->lockForUpdate()
                ->first();
            if ($tf && $tf->limit_value !== null) {
                $usedBytes = (int) DB::table('file_object')->where('tenant_id', $tenantId)->sum('size_bytes');
                $limitBytes = (float) $tf->limit_value * 1024 * 1024;
                if (($usedBytes + $sizeBytes) > $limitBytes) {
                    throw ValidationException::withMessages(['file' => 'Tenant file storage limit exceeded.']);
                }
            }
        }
        $fileId = (string) Str::uuid();
        $now = now();
        $storageKey = "tenants/{$tenantId}/patients/{$patientId}/{$folder}/{$fileId}_" . $file->getClientOriginalName();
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
        if ($feature) {
            DB::table('usage_record')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'feature_id' => $feature->id,
                'period_start' => $now->copy()->startOfMonth()->toDateString(),
                'period_end' => $now->copy()->endOfMonth()->toDateString(),
                'quantity' => round($sizeBytes / (1024 * 1024), 4),
                'created_at' => $now,
            ]);
        }
        return $fileId;
    }
    private function assertPatientInTenant(string $tenantId, string $patientId): void
    {
        if (! DB::table('patient')->where('id', $patientId)->where('tenant_id', $tenantId)->exists()) {
            throw ValidationException::withMessages(['patient_id' => 'Patient not found.']);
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
