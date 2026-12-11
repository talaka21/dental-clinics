<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Services\AccessService;
use App\Services\LabOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LabController extends Controller
{
    public function listLabs(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'lab.manage'), 403, 'Forbidden.');

        $labs = DB::table('dental_lab')
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $labs]);
    }

    public function storeLab(Request $request, AccessService $access, LabOrderService $labService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'lab.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'avg_turnaround_days' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $id = $labService->saveLab($tenantId, $validated, $user->id);

        return response()->json(['message' => 'Dental lab saved.', 'data' => ['id' => $id]], 201);
    }

    public function updateLab(Request $request, string $id, AccessService $access, LabOrderService $labService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'lab.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'avg_turnaround_days' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $labService->saveLab($tenantId, $validated, $user->id, $id);

        return response()->json(['message' => 'Dental lab updated.']);
    }

    public function listOrders(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'lab.order.track'), 403, 'Forbidden.');

        $orders = DB::table('lab_order')
            ->join('dental_lab', 'dental_lab.id', '=', 'lab_order.lab_id')
            ->join('patient', 'patient.id', '=', 'lab_order.patient_id')
            ->where('lab_order.tenant_id', $tenantId)
            ->orderByDesc('lab_order.created_at')
            ->get([
                'lab_order.*',
                'dental_lab.name as lab_name',
                'patient.patient_number',
                'patient.first_name as patient_first_name',
                'patient.last_name as patient_last_name',
            ]);

        return response()->json(['data' => $orders]);
    }

    public function storeOrder(Request $request, AccessService $access, LabOrderService $labService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'lab.order.create'), 403, 'Forbidden.');

        $validated = $request->validate([
            'lab_id' => ['required', 'uuid'],
            'patient_id' => ['required', 'uuid'],
            'provider_id' => ['nullable', 'uuid'],
            'appointment_id' => ['nullable', 'uuid'],
            'delivery_appointment_id' => ['nullable', 'uuid'],
            'order_number' => ['nullable', 'string', 'max:50'],
            'prosthetic_type' => ['required', 'string', 'max:100'],
            'tooth_numbers' => ['nullable', 'array'],
            'shade_code' => ['nullable', 'string', 'max:20'],
            'material' => ['nullable', 'string', 'max:100'],
            'expected_delivery_date' => ['nullable', 'date'],
            'lab_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $id = $labService->createOrder($tenantId, $validated, $user->id);

        return response()->json(['message' => 'Lab order created.', 'data' => ['id' => $id]], 201);
    }

    public function updateOrder(Request $request, string $id, AccessService $access, LabOrderService $labService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'lab.order.track'), 403, 'Forbidden.');

        $validated = $request->validate([
            'status' => ['sometimes', 'string', 'in:sent,in_production,delivered,cancelled'],
            'expected_delivery_date' => ['nullable', 'date'],
            'sent_at' => ['nullable', 'date'],
            'delivered_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $labService->updateTracking($tenantId, $id, $validated, $user->id);

        return response()->json(['message' => 'Lab order updated.']);
    }

    public function resolveIssue(Request $request, string $orderId, string $issueId, AccessService $access, LabOrderService $labService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'lab.issue.resolve'), 403, 'Forbidden.');

        $validated = $request->validate([
            'resolution' => ['required', 'string', 'max:1000'],
        ]);

        $labService->resolveIssue($tenantId, $orderId, $issueId, $validated['resolution'], $user->id);

        return response()->json(['message' => 'Lab order issue resolved.']);
    }
}
