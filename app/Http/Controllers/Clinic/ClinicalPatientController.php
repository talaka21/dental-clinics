<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Services\AccessService;
use App\Services\ClinicalPatientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicalPatientController extends Controller
{
    public function storeMedicalHistory(Request $request, string $patientId, AccessService $access, ClinicalPatientService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.medical_history.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'condition_name' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string'],
            'status' => ['sometimes', 'string', 'in:active,resolved,chronic'],
            'diagnosed_at' => ['nullable', 'date'],
        ]);

        $id = $service->addMedicalHistory($tenantId, $patientId, $validated, $user->id);

        return response()->json(['message' => 'Medical history recorded.', 'data' => ['id' => $id]], 201);
    }

    public function updateMedicalHistory(Request $request, string $patientId, string $historyId, AccessService $access, ClinicalPatientService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.medical_history.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'condition_name' => ['sometimes', 'string', 'max:255'],
            'details' => ['nullable', 'string'],
            'status' => ['sometimes', 'string', 'in:active,resolved,chronic'],
            'diagnosed_at' => ['nullable', 'date'],
        ]);

        $service->updateMedicalHistory($tenantId, $patientId, $historyId, $validated, $user->id);

        return response()->json(['message' => 'Medical history updated.']);
    }

    public function storeAllergy(Request $request, string $patientId, AccessService $access, ClinicalPatientService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.allergy.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'allergen' => ['required', 'string', 'max:255'],
            'reaction' => ['nullable', 'string', 'max:255'],
            'severity' => ['sometimes', 'string', 'in:mild,moderate,severe'],
        ]);

        $id = $service->addAllergy($tenantId, $patientId, $validated, $user->id);

        return response()->json(['message' => 'Allergy recorded.', 'data' => ['id' => $id]], 201);
    }

    public function resolveAllergy(Request $request, string $patientId, string $allergyId, AccessService $access, ClinicalPatientService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.allergy.manage'), 403, 'Forbidden.');

        $service->resolveAllergy($tenantId, $patientId, $allergyId, $user->id);

        return response()->json(['message' => 'Allergy marked as resolved.']);
    }

    public function storeDentalChart(Request $request, string $patientId, AccessService $access, ClinicalPatientService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.chart.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'tooth_number' => ['required', 'string', 'max:10'],
            'surface' => ['nullable', 'string', 'max:20'],
            'condition_code' => ['required', 'string', 'max:50'],
            'diagnosis' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'string', 'in:active,treated,monitoring,extracted'],
            'observed_at' => ['nullable', 'date'],
        ]);

        $id = $service->addDentalChartEntry($tenantId, $patientId, $validated, $user->id);

        return response()->json(['message' => 'Dental chart entry recorded.', 'data' => ['id' => $id]], 201);
    }

    public function clinicalHistory(Request $request, string $patientId, AccessService $access, ClinicalPatientService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.history.view'), 403, 'Forbidden.');

        $history = $service->getFullClinicalHistory($tenantId, $patientId, $user->id);

        return response()->json(['data' => $history]);
    }
}
