<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\StorePatientRequest;
use App\Http\Requests\Clinic\UpdatePatientRequest;
use App\Services\AccessService;
use App\Services\PatientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientController extends Controller
{
    public function index(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'patient.view'), 403, 'Forbidden.');

        $query = DB::table('patient')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at');

        // افتراضياً نعرض غير المؤرشفين إلا إذا طلب ?include_archived=1
        if (! $request->boolean('include_archived')) {
            $query->where('status', '!=', 'archived');
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('patient_number', 'like', "%{$search}%")
                  ->orWhere('national_id', 'like', "%{$search}%");
            });
        }

        return response()->json(['data' => $query->get()]);
    }

    public function show(Request $request, string $id, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'patient.view'), 403, 'Forbidden.');

        $patient = DB::table('patient')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        abort_unless($patient, 404, 'Patient not found.');

        return response()->json(['data' => $patient]);
    }

    public function store(StorePatientRequest $request, AccessService $access, PatientService $patientService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'patient.create'), 403, 'Forbidden.');

        $validated = $request->validated();

        // فحص الشبه إذا لم يرسل force = true
        if (empty($validated['force'])) {
            $similar = $patientService->findSimilar($tenantId, $validated);
            if (! empty($similar)) {
                return response()->json([
                    'message' => 'Similar patient record(s) found. Pass force=true to confirm registration.',
                    'warning' => 'duplicate_suspected',
                    'similar_patients' => $similar,
                ], 409);
            }
        }

        $id = $patientService->create($tenantId, $validated, $user->id);

        return response()->json([
            'message' => 'Patient registered successfully.',
            'data' => ['id' => $id],
        ], 201);
    }

    public function update(UpdatePatientRequest $request, string $id, AccessService $access, PatientService $patientService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'patient.update'), 403, 'Forbidden.');

        $patientService->update($tenantId, $id, $request->validated(), $user->id);

        return response()->json(['message' => 'Patient updated successfully.']);
    }

    public function archive(Request $request, string $id, AccessService $access, PatientService $patientService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'patient.archive'), 403, 'Forbidden.');

        $patientService->archive($tenantId, $id, $user->id);

        return response()->json(['message' => 'Patient archived successfully.']);
    }
}
