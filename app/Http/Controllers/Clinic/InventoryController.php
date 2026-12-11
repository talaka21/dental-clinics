<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Services\AccessService;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function items(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        $canAccess = $access->can($user->id, $tenantId, 'inventory.transaction.record')
            || $access->can($user->id, $tenantId, 'inventory.consumption.record')
            || $access->can($user->id, $tenantId, 'inventory.item.manage');
        abort_unless($canAccess, 403, 'Forbidden.');

        $items = DB::table('inventory_item')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'category', 'unit', 'tracking_type', 'unit_cost', 'current_stock', 'reorder_point']);

        return response()->json(['data' => $items]);
    }

    public function recordTransaction(Request $request, AccessService $access, InventoryService $inventory): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'inventory.transaction.record'), 403, 'Forbidden.');

        $validated = $request->validate([
            'branch_id' => ['required', 'uuid'],
            'item_id' => ['required', 'uuid'],
            'lot_id' => ['nullable', 'uuid'],
            'type' => ['required', 'string', 'in:purchase,consumption,return'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);
        abort_unless(in_array($validated['branch_id'], $allowedBranches, true), 403, 'Branch access denied.');

        $id = $inventory->recordTransaction($tenantId, $validated, $user->id);

        return response()->json(['message' => 'Inventory transaction recorded.', 'data' => ['id' => $id]], 201);
    }

    public function recordConsumption(Request $request, AccessService $access, InventoryService $inventory): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'inventory.consumption.record'), 403, 'Forbidden.');

        $validated = $request->validate([
            'branch_id' => ['required', 'uuid'],
            'item_id' => ['required', 'uuid'],
            'lot_id' => ['nullable', 'uuid'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'patient_id' => ['nullable', 'uuid'],
            'appointment_id' => ['nullable', 'uuid'],
            'performed_procedure_id' => ['nullable', 'uuid'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);
        abort_unless(in_array($validated['branch_id'], $allowedBranches, true), 403, 'Branch access denied.');

        $id = $inventory->recordConsumption($tenantId, $validated, $user->id);

        return response()->json(['message' => 'Material consumption recorded.', 'data' => ['id' => $id]], 201);
    }

    public function receiveShipment(Request $request, AccessService $access, InventoryService $inventory): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'inventory.shipment.receive'), 403, 'Forbidden.');

        $validated = $request->validate([
            'branch_id' => ['required', 'uuid'],
            'supplier_id' => ['nullable', 'uuid'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', 'uuid'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'lines.*.lot_number' => ['nullable', 'string', 'max:100'],
            'lines.*.expiry_date' => ['nullable', 'date'],
        ]);

        $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);
        abort_unless(in_array($validated['branch_id'], $allowedBranches, true), 403, 'Branch access denied.');

        $lots = $inventory->receiveShipment($tenantId, $validated['branch_id'], $validated['supplier_id'] ?? null, $validated['lines'], $user->id);

        return response()->json(['message' => 'Shipment received successfully.', 'data' => ['lot_ids' => $lots]], 201);
    }
}
