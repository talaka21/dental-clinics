<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TreatmentPlanService
{
    public function __construct(private ClinicalPatientService $clinicalPatient)
    {
    }

    // --- 1. دليل الإجراءات (US-DEN-15 / C-13) ---
    public function createProcedure(string $tenantId, array $data, string $actorUserId, bool $isAdmin = false): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId, $isAdmin) {
            if (! $isAdmin) {
                $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);
                if (array_key_exists('default_fee', $data) && $data['default_fee'] !== null) {
                    throw ValidationException::withMessages(['default_fee' => 'Only Admin can set default_fee (C-13).']);
                }
            }

            if (DB::table('procedure_catalog')->where('tenant_id', $tenantId)->where('code', $data['code'])->exists()) {
                throw ValidationException::withMessages(['code' => 'Procedure code already exists in this clinic.']);
            }

            $id = (string) Str::uuid();
            DB::table('procedure_catalog')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'code' => $data['code'],
                'name' => $data['name'],
                'category' => $data['category'] ?? null,
                'description' => $data['description'] ?? null,
                'default_fee' => $isAdmin ? ($data['default_fee'] ?? null) : null,
                'default_duration_minutes' => (int) ($data['default_duration_minutes'] ?? 30),
                'requires_lab' => (bool) ($data['requires_lab'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'created_at' => now(),
            ]);

            $this->audit($tenantId, $actorUserId, 'procedure_catalog', $id, 'create', [
                'code' => $data['code'],
                'name' => $data['name'],
            ]);

            return $id;
        });
    }

    public function updateProcedure(string $tenantId, string $procedureId, array $data, string $actorUserId, bool $isAdmin = false): void
    {
        DB::transaction(function () use ($tenantId, $procedureId, $data, $actorUserId, $isAdmin) {
            if (! $isAdmin) {
                $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);
                if (array_key_exists('default_fee', $data)) {
                    throw ValidationException::withMessages(['default_fee' => 'Only Admin can modify default_fee (C-13).']);
                }
            }

            $proc = DB::table('procedure_catalog')->where('id', $procedureId)->where('tenant_id', $tenantId)->lockForUpdate()->first();
            if (! $proc) {
                throw ValidationException::withMessages(['procedure' => 'Procedure not found.']);
            }

            $allowedFields = ['name', 'category', 'description', 'default_duration_minutes', 'requires_lab', 'is_active'];
            if ($isAdmin) {
                $allowedFields[] = 'default_fee';
            }

            $updates = array_intersect_key($data, array_flip($allowedFields));
            if (! empty($updates)) {
                DB::table('procedure_catalog')->where('id', $procedureId)->update($updates);
                $this->audit($tenantId, $actorUserId, 'procedure_catalog', $procedureId, 'update', $updates);
            }
        });
    }

    // --- 2. مواد الإجراء (US-DEN-33) ---
    public function upsertProcedureMaterial(string $tenantId, string $procedureId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $procedureId, $data, $actorUserId) {
            $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);

            $procExists = DB::table('procedure_catalog')->where('id', $procedureId)->where('tenant_id', $tenantId)->exists();
            if (! $procExists) {
                throw ValidationException::withMessages(['procedure_id' => 'Procedure not found.']);
            }

            $item = DB::table('inventory_item')->where('id', $data['inventory_item_id'])->where('tenant_id', $tenantId)->first();
            if (! $item || ! $item->is_active) {
                throw ValidationException::withMessages(['inventory_item_id' => 'Inventory item must be active and belong to this clinic.']);
            }

            $existing = DB::table('procedure_bom')
                ->where('tenant_id', $tenantId)
                ->where('procedure_id', $procedureId)
                ->where('inventory_item_id', $item->id)
                ->first();

            if ($existing) {
                DB::table('procedure_bom')->where('id', $existing->id)->update([
                    'standard_quantity' => round((float) $data['standard_quantity'], 3),
                    'unit' => $item->unit,
                    'is_optional' => (bool) ($data['is_optional'] ?? false),
                ]);

                $this->audit($tenantId, $actorUserId, 'procedure_bom', $existing->id, 'update', [
                    'standard_quantity' => $data['standard_quantity'],
                ]);

                return $existing->id;
            }

            $id = (string) Str::uuid();
            DB::table('procedure_bom')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'procedure_id' => $procedureId,
                'inventory_item_id' => $item->id,
                'standard_quantity' => round((float) $data['standard_quantity'], 3),
                'unit' => $item->unit,
                'is_optional' => (bool) ($data['is_optional'] ?? false),
            ]);

            $this->audit($tenantId, $actorUserId, 'procedure_bom', $id, 'create', [
                'procedure_id' => $procedureId,
                'inventory_item_id' => $item->id,
                'standard_quantity' => $data['standard_quantity'],
            ]);

            return $id;
        });
    }

    // --- 3. الخطط العلاجية (US-DEN-24..29) ---
    public function createPlan(string $tenantId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId) {
            $provider = $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);

            $patientExists = DB::table('patient')->where('id', $data['patient_id'])->where('tenant_id', $tenantId)->exists();
            if (! $patientExists) {
                throw ValidationException::withMessages(['patient_id' => 'Patient not found.']);
            }

            $id = (string) Str::uuid();
            $now = now();

            DB::table('treatment_plan')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'patient_id' => $data['patient_id'],
                'primary_provider_id' => $provider->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'status' => 'draft',
                'estimated_total' => round((float) ($data['estimated_total'] ?? 0), 2),
                'planned_start_date' => $data['planned_start_date'] ?? null,
                'planned_end_date' => $data['planned_end_date'] ?? null,
                'accepted_at' => null,
                'accepted_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit($tenantId, $actorUserId, 'treatment_plan', $id, 'create', [
                'patient_id' => $data['patient_id'],
                'title' => $data['title'],
                'status' => 'draft',
            ]);

            return $id;
        });
    }

    public function addPhase(string $tenantId, string $planId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $planId, $data, $actorUserId) {
            $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);

            $plan = DB::table('treatment_plan')->where('id', $planId)->where('tenant_id', $tenantId)->lockForUpdate()->first();
            if (! $plan || ! in_array($plan->status, ['draft', 'proposed'], true)) {
                throw ValidationException::withMessages(['status' => 'Phases can only be managed when plan status is draft or proposed.']);
            }

            $phaseExists = DB::table('treatment_plan_phase')
                ->where('tenant_id', $tenantId)
                ->where('treatment_plan_id', $planId)
                ->where('phase_number', (int) $data['phase_number'])
                ->exists();
            if ($phaseExists) {
                throw ValidationException::withMessages(['phase_number' => 'Phase number already exists in this plan.']);
            }

            $id = (string) Str::uuid();
            DB::table('treatment_plan_phase')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'treatment_plan_id' => $planId,
                'phase_number' => (int) $data['phase_number'],
                'title' => $data['title'],
                'estimated_cost' => round((float) ($data['estimated_cost'] ?? 0), 2),
                'status' => $data['status'] ?? 'pending',
                'created_at' => now(),
            ]);

            $this->audit($tenantId, $actorUserId, 'treatment_plan_phase', $id, 'create', [
                'treatment_plan_id' => $planId,
                'phase_number' => $data['phase_number'],
            ]);

            return $id;
        });
    }

    public function addStep(string $tenantId, string $planId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $planId, $data, $actorUserId) {
            $this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);

$plan = DB::table('treatment_plan')->where('id', $planId)->where('tenant_id', $tenantId)->lockForUpdate()->first();
if (! $plan || ! in_array($plan->status, ['draft', 'proposed'], true)) {
throw ValidationException::withMessages(['status' => 'Steps can only be managed when plan status is draft or proposed.']);
}
$phaseValid = DB::table('treatment_plan_phase')
->where('id', $data['phase_id'])
->where('treatment_plan_id', $planId)
->where('tenant_id', $tenantId)
->exists();
if (! $phaseValid) {
throw ValidationException::withMessages(['phase_id' => 'Phase does not belong to this treatment plan.']);
}
$proc = DB::table('procedure_catalog')
->where('id', $data['procedure_id'])
->where('tenant_id', $tenantId)
->where('is_active', true)
->first();
if (! $proc) {
throw ValidationException::withMessages(['procedure_id' => 'Active procedure not found.']);
}
$stepExists = DB::table('treatment_plan_step')
->where('tenant_id', $tenantId)
->where('treatment_plan_id', $planId)
->where('step_number', (int) $data['step_number'])
->exists();
if ($stepExists) {
throw ValidationException::withMessages(['step_number' => 'Step number already exists in this plan.']);
}
$id = (string) Str::uuid();
$estimatedCost = isset($data['estimated_cost']) ? (float) $data['estimated_cost'] : (float) ($proc->default_fee ?? 0);
DB::table('treatment_plan_step')->insert([
'id' => $id,
'tenant_id' => $tenantId,
'treatment_plan_id' => $planId,
'phase_id' => $data['phase_id'],
'procedure_id' => $proc->id,
'appointment_id' => $data['appointment_id'] ?? null,
'step_number' => (int) $data['step_number'],
'procedure_name_snapshot' => $proc->name,
'tooth_number' => $data['tooth_number'] ?? null,
'estimated_cost' => round($estimatedCost, 2),
'status' => $data['status'] ?? 'pending',
'created_at' => now(),
]);
$this->audit($tenantId, $actorUserId, 'treatment_plan_step', $id, 'create', [
'treatment_plan_id' => $planId,
'step_number' => $data['step_number'],
'procedure_name' => $proc->name,
]);
return $id;
});
}
public function acceptPlan(string $tenantId, string $planId, string $consentMethod, ?string $documentId, string $actorUserId): void
{
DB::transaction(function () use ($tenantId, $planId, $consentMethod, $documentId, $actorUserId) {
$this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);
$plan = DB::table('treatment_plan')->where('id', $planId)->where('tenant_id', $tenantId)->lockForUpdate()->first();
if (! $plan || $plan->status !== 'proposed') {
throw ValidationException::withMessages(['status' => 'Only treatment plans in proposed status can be accepted.']);
}
// التحقق من عدم وجود موافقة ملغاة مرتبطة بالخطة (US-DEN-27 Scenario 3)
$hasRevoked = DB::table('patient_consent')
->where('tenant_id', $tenantId)
->where('related_treatment_plan_id', $planId)
->whereNotNull('revoked_at')
->exists();
if ($hasRevoked) {
throw ValidationException::withMessages(['consent' => 'Cannot accept a plan with a revoked consent record.']);
}
$now = now();
// تسجيل موافقة المريض في نفس المعاملة (UC16 + UC44)
DB::table('patient_consent')->insert([
'id' => (string) Str::uuid(),
'tenant_id' => $tenantId,
'patient_id' => $plan->patient_id,
'consent_type' => 'treatment_plan_acceptance',
'related_treatment_plan_id' => $planId,
'method' => $consentMethod,
'document_id' => $documentId,
'consented_at' => $now,
'consented_by' => $actorUserId,
'revoked_at' => null,
]);
DB::table('treatment_plan')->where('id', $planId)->update([
'status' => 'accepted',
'accepted_at' => $now,
'accepted_by' => $actorUserId,
'updated_at' => $now,
]);
$this->audit($tenantId, $actorUserId, 'treatment_plan', $planId, 'accept', [
'status' => 'accepted',
'accepted_at' => $now->toDateTimeString(),
'consent_method' => $consentMethod,
]);
});
}
public function updatePlanStatus(string $tenantId, string $planId, string $newStatus, string $actorUserId): void
{
DB::transaction(function () use ($tenantId, $planId, $newStatus, $actorUserId) {
$this->clinicalPatient->requireActiveDentist($tenantId, $actorUserId);
$plan = DB::table('treatment_plan')->where('id', $planId)->where('tenant_id', $tenantId)->lockForUpdate()->first();
if (! $plan) {
throw ValidationException::withMessages(['plan' => 'Treatment plan not found.']);
}
// US-DEN-28: accepted يتم عبر UC44 فقط
$allowed = [
'draft'       => ['proposed', 'cancelled'],
'proposed'    => ['cancelled'],
'accepted'    => ['in_progress', 'cancelled'],
'in_progress' => ['completed', 'cancelled'],
'completed'   => [],
'cancelled'   => [],
];
if (! in_array($newStatus, $allowed[$plan->status] ?? [], true)) {
throw ValidationException::withMessages([
'status' => "Invalid treatment plan status transition from '{$plan->status}' to '{$newStatus}'.",
]);
}
$oldStatus = $plan->status;
DB::table('treatment_plan')->where('id', $planId)->update([
'status' => $newStatus,
'updated_at' => now(),
]);
DB::table('audit_log')->insert([
'id' => (string) Str::uuid(),
'tenant_id' => $tenantId,
'scope' => 'tenant',
'user_id' => $actorUserId,
'entity_type' => 'treatment_plan',
'entity_id' => $planId,
'action' => 'status_change',
'old_values' => json_encode(['status' => $oldStatus]),
'new_values' => json_encode(['status' => $newStatus]),
'created_at' => now(),
]);
});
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
