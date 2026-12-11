<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Services\AccessService;
use App\Services\TreatmentPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TreatmentPlanController extends Controller
{
    // --- Procedure Catalog & Materials ---
    public function listProcedures(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        $canView = $access->can($user->id, $tenantId, 'procedure.catalog.manage')
            || $access->can($user->id, $tenantId, 'clinical.procedure.record');
        abort_unless($canView, 403, 'Forbidden.');

        $procedures = DB::table('procedure_catalog')
            ->where('tenant_id', $tenantId)
            ->orderBy('code')
            ->get();

        return response()->json(['data' => $procedures]);
    }

    public function storeProcedure(Request $request, AccessService $access, TreatmentPlanService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'procedure.catalog.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'default_fee' => ['nullable', 'numeric', 'min:0'],
            'default_duration_minutes' => ['sometimes', 'integer', 'min:1'],
            'requires_lab' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $isAdmin = $access->can($user->id, $tenantId, 'user.manage');
        $id = $service->createProcedure($tenantId, $validated, $user->id, $isAdmin);

        return response()->json(['message' => 'Procedure created.', 'data' => ['id' => $id]], 201);
    }

    public function updateProcedure(Request $request, string $id, AccessService $access, TreatmentPlanService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'procedure.catalog.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'default_fee' => ['nullable', 'numeric', 'min:0'],
            'default_duration_minutes' => ['sometimes', 'integer', 'min:1'],
            'requires_lab' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $isAdmin = $access->can($user->id, $tenantId, 'user.manage');
        $service->updateProcedure($tenantId, $id, $validated, $user->id, $isAdmin);

        return response()->json(['message' => 'Procedure updated.']);
    }

    public function upsertMaterial(Request $request, string $procedureId, AccessService $access, TreatmentPlanService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'procedure.material.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'inventory_item_id' => ['required', 'uuid'],
            'standard_quantity' => ['required', 'numeric', 'gt:0'],
            'is_optional' => ['sometimes', 'boolean'],
        ]);

        $id = $service->upsertProcedureMaterial($tenantId, $procedureId, $validated, $user->id);

        return response()->json(['message' => 'Procedure material saved.', 'data' => ['id' => $id]], 201);
    }

    // --- Treatment Plans ---
    public function showPlan(Request $request, string $id, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'treatment_plan.view'), 403, 'Forbidden.');

        $plan = DB::table('treatment_plan')->where('id', $id)->where('tenant_id', $tenantId)->first();
        abort_unless($plan, 404, 'Treatment plan not found.');

        $phases = DB::table('treatment_plan_phase')->where('treatment_plan_id', $id)->orderBy('phase_number')->get();
        $steps = DB::table('treatment_plan_step')->where('treatment_plan_id', $id)->orderBy('step_number')->get();
        $consents = DB::table('patient_consent')->where('related_treatment_plan_id', $id)->get();

        return response()->json([
            'data' => [
                'plan' => $plan,
                'phases' => $phases,
                'steps' => $steps,
                'consents' => $consents,
            ],
        ]);
    }

    public function storePlan(Request $request, AccessService $access, TreatmentPlanService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'treatment_plan.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'patient_id' => ['required', 'uuid'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'estimated_total' => ['sometimes', 'numeric', 'min:0'],
            'planned_start_date' => ['nullable', 'date'],
            'planned_end_date' => ['nullable', 'date', 'after_or_equal:planned_start_date'],
        ]);

        $id = $service->createPlan($tenantId, $validated, $user->id);

        return response()->json(['message' => 'Treatment plan created.', 'data' => ['id' => $id]], 201);
    }

    public function addPhase(Request $request, string $planId, AccessService $access, TreatmentPlanService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'treatment_plan.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'phase_number' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:255'],
            'estimated_cost' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $id = $service->addPhase($tenantId, $planId, $validated, $user->id);

        return response()->json(['message' => 'Phase added.', 'data' => ['id' => $id]], 201);
    }

    public function addStep(Request $request, string $planId, AccessService $access, TreatmentPlanService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'treatment_plan.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'phase_id' => ['required', 'uuid'],
            'procedure_id' => ['required', 'uuid'],
            'appointment_id' => ['nullable', 'uuid'],
            'step_number' => ['required', 'integer', 'min:1'],
            'tooth_number' => ['nullable', 'string', 'max:10'],
            'estimated_cost' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $id = $service->addStep($tenantId, $planId, $validated, $user->id);

        return response()->json(['message' => 'Step added.', 'data' => ['id' => $id]], 201);
    }

    public function acceptPlan(Request $request, string $planId, AccessService $access, TreatmentPlanService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'treatment_plan.accept'), 403, 'Forbidden.');

        $validated = $request->validate([
            'method' => ['required', 'string', 'in:written,electronic,verbal'],
            'document_id' => ['nullable', 'uuid'],
        ]);

        $service->acceptPlan($tenantId, $planId, $validated['method'], $validated['document_id'] ?? null, $user->id);

        return response()->json(['message' => 'Treatment plan accepted and patient consent recorded.']);
    }

    public function updatePlanStatus(Request $request, string $planId, AccessService $access, TreatmentPlanService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'treatment_plan.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:proposed,in_progress,completed,cancelled'],
        ]);

        $service->updatePlanStatus($tenantId, $planId, $validated['status'], $user->id);

        return response()->json(['message' => "Treatment plan status updated to {$validated['status']}."]);
    }
}
