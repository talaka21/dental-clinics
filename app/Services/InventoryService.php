<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function recordTransaction(string $tenantId, array $data, string $actorUserId, bool $allowAdminTypes = false): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId, $allowAdminTypes) {
            $type = $data['type'];
            $secretaryTypes = ['purchase', 'consumption', 'return'];
            $allTypes = ['purchase', 'consumption', 'return', 'adjustment', 'transfer', 'expiry'];

            if (! in_array($type, $allowAdminTypes ? $allTypes : $secretaryTypes, true)) {
                throw ValidationException::withMessages(['type' => "Transaction type '{$type}' is not permitted."]);
            }

            $quantity = round((float) $data['quantity'], 3);
            if ($quantity <= 0) {
                throw ValidationException::withMessages(['quantity' => 'Quantity must be greater than zero.']);
            }

            $item = DB::table('inventory_item')
                ->where('id', $data['item_id'])
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $item || ! $item->is_active) {
                throw ValidationException::withMessages(['item_id' => 'Inventory item is inactive or not found.']);
            }

            // purchase و return تزيد المخزون (in)، و consumption تنقصه (out)
            $direction = in_array($type, ['purchase', 'return'], true) ? 'in' : 'out';

            if ($direction === 'out' && (float) $item->current_stock < $quantity) {
                throw ValidationException::withMessages(['quantity' => 'Insufficient stock. Stock cannot go negative.']);
            }

            // فحص الدفعة (Lot) إذا تم تحديدها
            if (! empty($data['lot_id'])) {
                $lot = DB::table('inventory_lot')
                    ->where('id', $data['lot_id'])
                    ->where('tenant_id', $tenantId)
                    ->where('item_id', $item->id)
                    ->lockForUpdate()
                    ->first();

                if (! $lot) {
                    throw ValidationException::withMessages(['lot_id' => 'Inventory lot not found for this item.']);
                }

                if ($direction === 'out' && (float) $lot->quantity < $quantity) {
                    throw ValidationException::withMessages(['quantity' => 'Insufficient quantity in selected lot.']);
                }

                $newLotQty = $direction === 'in'
                    ? round((float) $lot->quantity + $quantity, 3)
                    : round((float) $lot->quantity - $quantity, 3);

                DB::table('inventory_lot')->where('id', $lot->id)->update(['quantity' => $newLotQty]);
            }

            $newStock = $direction === 'in'
                ? round((float) $item->current_stock + $quantity, 3)
                : round((float) $item->current_stock - $quantity, 3);

            DB::table('inventory_item')->where('id', $item->id)->update(['current_stock' => $newStock]);

            $txId = (string) Str::uuid();
            $unitCost = isset($data['unit_cost']) ? (float) $data['unit_cost'] : (float) $item->unit_cost;

            DB::table('inventory_transaction')->insert([
                'id' => $txId,
                'tenant_id' => $tenantId,
                'branch_id' => $data['branch_id'],
                'item_id' => $item->id,
                'lot_id' => $data['lot_id'] ?? null,
                'type' => $type,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'performed_by' => $actorUserId,
                'created_at' => now(),
                'direction' => $direction,
                'reason' => $data['reason'] ?? null,
            ]);

            $this->audit($tenantId, $data['branch_id'], $actorUserId, 'inventory_transaction', $txId, 'create', [
                'item_id' => $item->id,
                'type' => $type,
                'direction' => $direction,
                'quantity' => $quantity,
                'new_stock' => $newStock,
            ]);

            return $txId;
        });
    }

    public function recordConsumption(string $tenantId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId) {
            $item = DB::table('inventory_item')
                ->where('id', $data['item_id'])
                ->where('tenant_id', $tenantId)
                ->first();

            if (! $item) {
                throw ValidationException::withMessages(['item_id' => 'Inventory item not found.']);
            }

            $txId = $this->recordTransaction($tenantId, [
                'branch_id' => $data['branch_id'],
                'item_id' => $data['item_id'],
                'lot_id' => $data['lot_id'] ?? null,
                'type' => 'consumption',
                'quantity' => $data['quantity'],
                'unit_cost' => $item->unit_cost,
                'reference_type' => ! empty($data['performed_procedure_id']) ? 'performed_procedure' : 'manual',
                'reference_id' => $data['performed_procedure_id'] ?? null,
                'reason' => $data['reason'] ?? null,
            ], $actorUserId);

            $usageId = (string) Str::uuid();
            DB::table('consumable_usage')->insert([
                'id' => $usageId,
                'tenant_id' => $tenantId,
                'patient_id' => $data['patient_id'] ?? null,
                'appointment_id' => $data['appointment_id'] ?? null,
                'performed_procedure_id' => $data['performed_procedure_id'] ?? null,
                'item_id' => $item->id,
                'lot_id' => $data['lot_id'] ?? null,
                'inventory_transaction_id' => $txId,
                'quantity' => round((float) $data['quantity'], 3),
                'unit_cost_snapshot' => (float) $item->unit_cost,
                'source' => 'manual',
                'recorded_by' => $actorUserId,
                'created_at' => now(),
            ]);

            return $usageId;
        });
    }

    public function receiveShipment(string $tenantId, string $branchId, ?string $supplierId, array $lines, string $actorUserId): array
    {
        return DB::transaction(function () use ($tenantId, $branchId, $supplierId, $lines, $actorUserId) {
            $createdLots = [];
            $now = now();

            foreach ($lines as $line) {
                $item = DB::table('inventory_item')
                    ->where('id', $line['item_id'])
                    ->where('tenant_id', $tenantId)
                    ->first();

                if (! $item || ! $item->is_active) {
                    throw ValidationException::withMessages(['lines' => 'One or more inventory items are invalid or inactive.']);
                }

                $lotId = null;
                if (! empty($line['lot_number']) || $item->tracking_type === 'lot') {
                    $lotId = (string) Str::uuid();
                    DB::table('inventory_lot')->insert([
                        'id' => $lotId,
                        'tenant_id' => $tenantId,
                        'item_id' => $item->id,
                        'branch_id' => $branchId,
                        'supplier_id' => $supplierId,
                        'lot_number' => $line['lot_number'] ?? ('LOT-' . date('Ymd') . '-' . strtoupper(Str::random(4))),
                        'quantity' => 0, // ستزيد تلقائياً عبر recordTransaction
                        'unit_cost' => (float) ($line['unit_cost'] ?? $item->unit_cost),
                        'expiry_date' => $line['expiry_date'] ?? null,
                        'received_at' => $now->toDateString(),
                        'status' => 'active',
                    ]);
                    $createdLots[] = $lotId;
                }

                $this->recordTransaction($tenantId, [
                    'branch_id' => $branchId,
                    'item_id' => $item->id,
                    'lot_id' => $lotId,
                    'type' => 'purchase',
                    'quantity' => $line['quantity'],
                    'unit_cost' => $line['unit_cost'] ?? $item->unit_cost,
                    'reference_type' => 'shipment',
                    'reference_id' => $supplierId,
                ], $actorUserId);
            }

            return $createdLots;
        });
    }

    private function audit(string $tenantId, ?string $branchId, ?string $userId, string $entityType, string $entityId, string $action, array $new): void
    {
        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'tenant',
            'branch_id' => $branchId,
            'user_id' => $userId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'new_values' => json_encode($new),
            'created_at' => now(),
        ]);
    }
}
