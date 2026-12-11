<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClinicalPatientService
{
    /**
     * التحقق من أن المستخدم طبيب نشط في هذه العيادة (Cross-Cutting Rule)
     */
    public function requireActiveDentist(string $tenantId, string $userId): object
    {
        $provider = DB::table('provider')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('provider_type', 'dentist')
            ->where('is_active', true)
            ->first();

        if (! $provider) {
            throw ValidationException::withMessages([
                'provider' => 'Active dentist provider record is required for clinical actions.',
            ]);
        }

        return $provider;
    }

    // --- 1. التاريخ الطبي (US-DEN-04) ---
    public function addMedicalHistory(string $tenantId, string $patientId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $patientId, $data, $actorUserId) {
            $this->requireActiveDentist($tenantId, $actorUserId);
            $this->assertPatientExists($tenantId, $patientId);

            $id = (string) Str::uuid();
            DB::table('patient_medical_history')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'patient_id' => $patientId,
                'condition_name' => $data['condition_name'],
                'details' => $data['details'] ?? null,
                'status' => $data['status'] ?? 'active',
                'diagnosed_at' => $data['diagnosed_at'] ?? null,
                'recorded_by' => $actorUserId,
            ]);

            $this->audit($tenantId, $actorUserId, 'patient_medical_history', $id, 'create', [
                'patient_id' => $patientId,
                'condition_name' => $data['condition_name'],
            ]);

            return $id;
        });
    }

    public function updateMedicalHistory(string $tenantId, string $patientId, string $historyId, array $data, string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $patientId, $historyId, $data, $actorUserId) {
            $this->requireActiveDentist($tenantId, $actorUserId);

            $entry = DB::table('patient_medical_history')
                ->where('id', $historyId)
                ->where('tenant_id', $tenantId)
                ->where('patient_id', $patientId)
                ->lockForUpdate()
                ->first();

            if (! $entry) {
                throw ValidationException::withMessages(['history' => 'Medical history entry not found.']);
            }

            $updates = array_intersect_key($data, array_flip(['condition_name', 'details', 'status', 'diagnosed_at']));
            DB::table('patient_medical_history')->where('id', $historyId)->update($updates);

            $this->audit($tenantId, $actorUserId, 'patient_medical_history', $historyId, 'update', $updates);
        });
    }

    // --- 2. الحساسيات (US-DEN-05) ---
    public function addAllergy(string $tenantId, string $patientId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $patientId, $data, $actorUserId) {
            $this->requireActiveDentist($tenantId, $actorUserId);
            $this->assertPatientExists($tenantId, $patientId);

            $id = (string) Str::uuid();
            $now = now();

            DB::table('patient_allergy')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'patient_id' => $patientId,
                'allergen' => $data['allergen'],
                'reaction' => $data['reaction'] ?? null,
                'severity' => $data['severity'] ?? 'moderate', // mild, moderate, severe
                'recorded_by' => $actorUserId,
                'recorded_at' => $now,
                'resolved_at' => null,
            ]);

            $this->audit($tenantId, $actorUserId, 'patient_allergy', $id, 'create', [
                'patient_id' => $patientId,
                'allergen' => $data['allergen'],
                'severity' => $data['severity'] ?? 'moderate',
            ]);

            return $id;
        });
    }

    public function resolveAllergy(string $tenantId, string $patientId, string $allergyId, string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $patientId, $allergyId, $actorUserId) {
            $this->requireActiveDentist($tenantId, $actorUserId);

            $allergy = DB::table('patient_allergy')
                ->where('id', $allergyId)
                ->where('tenant_id', $tenantId)
                ->where('patient_id', $patientId)
                ->lockForUpdate()
                ->first();

            if (! $allergy || $allergy->resolved_at !== null) {
                throw ValidationException::withMessages(['allergy' => 'Allergy not found or already resolved.']);
            }

            $now = now();
            DB::table('patient_allergy')->where('id', $allergyId)->update(['resolved_at' => $now]);

            $this->audit($tenantId, $actorUserId, 'patient_allergy', $allergyId, 'resolve', [
                'resolved_at' => $now->toDateTimeString(),
            ]);
        });
    }

    // --- 3. المخطط السني (US-DEN-19: سجل جديد لكل تحديث بدون حذف التاريخ) ---
    public function addDentalChartEntry(string $tenantId, string $patientId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $patientId, $data, $actorUserId) {
            $this->requireActiveDentist($tenantId, $actorUserId);
            $this->assertPatientExists($tenantId, $patientId);

            $id = (string) Str::uuid();
            $now = now();

            DB::table('dental_chart_entry')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'patient_id' => $patientId,
                'tooth_number' => $data['tooth_number'], // FDI numbering e.g. 11, 26, 48
                'surface' => $data['surface'] ?? null,
                'condition_code' => $data['condition_code'],
                'diagnosis' => $data['diagnosis'] ?? null,
                'status' => $data['status'] ?? 'active',
                'observed_at' => $data['observed_at'] ?? $now,
                'recorded_by' => $actorUserId,
            ]);

            $this->audit($tenantId, $actorUserId, 'dental_chart_entry', $id, 'create', [
                'patient_id' => $patientId,
                'tooth_number' => $data['tooth_number'],
                'condition_code' => $data['condition_code'],
            ]);

            return $id;
        });
    }

    // --- 4. السجل السريري الشامل للقراءة فقط (US-DEN-18 / UC35) ---
    public function getFullClinicalHistory(string $tenantId, string $patientId, string $actorUserId): array
    {
        $this->assertPatientExists($tenantId, $patientId);

        $history = [
            'allergies' => DB::table('patient_allergy')
                ->where('tenant_id', $tenantId)->where('patient_id', $patientId)
                ->orderByDesc('recorded_at')->get(),
            'medical_history' => DB::table('patient_medical_history')
                ->where('tenant_id', $tenantId)->where('patient_id', $patientId)
                ->orderByDesc('diagnosed_at')->get(),
            'dental_chart' => DB::table('dental_chart_entry')
                ->where('tenant_id', $tenantId)->where('patient_id', $patientId)
                ->orderByDesc('observed_at')->get(),
            'clinical_notes' => DB::table('clinical_note')
                ->where('tenant_id', $tenantId)->where('patient_id', $patientId)
                ->orderByDesc('created_at')->get(),
            'performed_procedures' => DB::table('performed_procedure')
                ->join('procedure_catalog', 'procedure_catalog.id', '=', 'performed_procedure.procedure_id')
                ->where('performed_procedure.tenant_id', $tenantId)
                ->where('performed_procedure.patient_id', $patientId)
                ->orderByDesc('performed_procedure.created_at')
                ->get(['performed_procedure.*', 'procedure_catalog.code', 'procedure_catalog.name']),
            'xray_images' => DB::table('xray_image')
                ->where('tenant_id', $tenantId)->where('patient_id', $patientId)
                ->orderByDesc('captured_at')->get(),
            'voice_notes' => DB::table('voice_note')
                ->where('tenant_id', $tenantId)->where('patient_id', $patientId)
                ->orderByDesc('created_at')->get(),
            'treatment_plans' => DB::table('treatment_plan')
                ->where('tenant_id', $tenantId)->where('patient_id', $patientId)
                ->orderByDesc('created_at')->get(),
        ];

        // US-DEN-18 Scenario 2: تسجيل الاطلاع على السجل السريري في audit_log
        $this->audit($tenantId, $actorUserId, 'patient_clinical_history', $patientId, 'view', [
            'patient_id' => $patientId,
        ]);

        return $history;
    }

    private function assertPatientExists(string $tenantId, string $patientId): void
    {
        $exists = DB::table('patient')
            ->where('id', $patientId)
            ->where('tenant_id', $tenantId)
            ->exists();

        if (! $exists) {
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
