<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FinancialManagementService
{
    public function saveSupplier(string $tenantId, array $data, string $actorUserId, ?string $supplierId = null): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId, $supplierId) {
            if ($supplierId) {
                $exists = DB::table('supplier')->where('id', $supplierId)->where('tenant_id', $tenantId)->exists();
                if (! $exists) {
                    throw ValidationException::withMessages(['supplier' => 'Supplier not found.']);
                }
                $updates = array_intersect_key($data, array_flip(['name', 'contact_name', 'phone', 'email', 'address', 'is_active']));
                DB::table('supplier')->where('id', $supplierId)->update($updates);
                $this->audit($tenantId, null, $actorUserId, 'supplier', $supplierId, 'update', $updates);
                return $supplierId;
            }

            $id = (string) Str::uuid();
            DB::table('supplier')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'name' => $data['name'],
                'contact_name' => $data['contact_name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);
            $this->audit($tenantId, null, $actorUserId, 'supplier', $id, 'create', ['name' => $data['name']]);
            return $id;
        });
    }

    public function saveInventoryItem(string $tenantId, array $data, string $actorUserId, ?string $itemId = null): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId, $itemId) {
            if (! empty($data['preferred_supplier_id'])) {
                $supActive = DB::table('supplier')
                    ->where('id', $data['preferred_supplier_id'])
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->exists();
                if (! $supActive) {
                    throw ValidationException::withMessages(['preferred_supplier_id' => 'Supplier must be active.']);
                }
            }

            if ($itemId) {
                $exists = DB::table('inventory_item')->where('id', $itemId)->where('tenant_id', $tenantId)->exists();
                if (! $exists) {
                    throw ValidationException::withMessages(['item' => 'Inventory item not found.']);
                }
                $updates = array_intersect_key($data, array_flip(['name', 'category', 'unit', 'tracking_type', 'unit_cost', 'reorder_point', 'reorder_quantity', 'expiry_alert_days', 'preferred_supplier_id', 'is_active']));
                DB::table('inventory_item')->where('id', $itemId)->update($updates);
                $this->audit($tenantId, null, $actorUserId, 'inventory_item', $itemId, 'update', $updates);
                return $itemId;
            }

            if (DB::table('inventory_item')->where('tenant_id', $tenantId)->where('sku', $data['sku'])->exists()) {
                throw ValidationException::withMessages(['sku' => 'SKU already exists in this clinic.']);
            }

            $id = (string) Str::uuid();
            DB::table('inventory_item')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'sku' => $data['sku'],
                'name' => $data['name'],
                'category' => $data['category'] ?? null,
                'unit' => $data['unit'],
                'tracking_type' => $data['tracking_type'] ?? 'standard',
                'unit_cost' => round((float) ($data['unit_cost'] ?? 0), 2),
                'reorder_point' => round((float) ($data['reorder_point'] ?? 0), 3),
                'reorder_quantity' => round((float) ($data['reorder_quantity'] ?? 0), 3),
                'current_stock' => 0,
                'expiry_alert_days' => $data['expiry_alert_days'] ?? null,
                'preferred_supplier_id' => $data['preferred_supplier_id'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);
            $this->audit($tenantId, null, $actorUserId, 'inventory_item', $id, 'create', ['sku' => $data['sku'], 'name' => $data['name']]);
            return $id;
        });
    }

    public function updateLotStatus(string $tenantId, string $lotId, array $data, string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $lotId, $data, $actorUserId) {
            $lot = DB::table('inventory_lot')->where('id', $lotId)->where('tenant_id', $tenantId)->lockForUpdate()->first();
            if (! $lot) {
                throw ValidationException::withMessages(['lot' => 'Inventory lot not found.']);
            }

            $updates = array_intersect_key($data, array_flip(['status', 'expiry_date']));
            if (! empty($updates)) {
                DB::table('inventory_lot')->where('id', $lotId)->update($updates);
                $this->audit($tenantId, $lot->branch_id, $actorUserId, 'inventory_lot', $lotId, 'update', $updates);
            }
        });
    }

    public function recordAdminInventoryTransaction(string $tenantId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId) {
            $type = $data['type'];
            $quantity = round((float) $data['quantity'], 3);

            if (in_array($type, ['purchase', 'return'], true)) {
                $direction = 'in';
            } elseif (in_array($type, ['consumption', 'expiry'], true)) {
                $direction = 'out';
            } else {
                if (empty($data['direction']) || ! in_array($data['direction'], ['in', 'out'], true) || empty($data['reason'])) {
                    throw ValidationException::withMessages(['direction' => 'Adjustment and transfer require direction (in/out) and reason.']);
                }
                $direction = $data['direction'];
            }

            $item = DB::table('inventory_item')->where('id', $data['item_id'])->where('tenant_id', $tenantId)->lockForUpdate()->first();
            if (! $item || ! $item->is_active) {
                throw ValidationException::withMessages(['item_id' => 'Active inventory item not found.']);
            }

            if ($direction === 'out' && (float) $item->current_stock < $quantity) {
                throw ValidationException::withMessages(['quantity' => 'Insufficient stock. Stock cannot go negative.']);
            }

            if (! empty($data['lot_id'])) {
                $lot = DB::table('inventory_lot')->where('id', $data['lot_id'])->where('tenant_id', $tenantId)->where('item_id', $item->id)->lockForUpdate()->first();
                if (! $lot) {
                    throw ValidationException::withMessages(['lot_id' => 'Lot not found.']);
                }
                if ($direction === 'out' && (float) $lot->quantity < $quantity) {
                    throw ValidationException::withMessages(['quantity' => 'Insufficient lot stock.']);
                }
                $newLotQty = $direction === 'in' ? round((float) $lot->quantity + $quantity, 3) : round((float) $lot->quantity - $quantity, 3);
                DB::table('inventory_lot')->where('id', $lot->id)->update(['quantity' => $newLotQty]);
            }

            $newStock = $direction === 'in' ? round((float) $item->current_stock + $quantity, 3) : round((float) $item->current_stock - $quantity, 3);
            DB::table('inventory_item')->where('id', $item->id)->update(['current_stock' => $newStock]);

            $txId = (string) Str::uuid();
            DB::table('inventory_transaction')->insert([
                'id' => $txId,
                'tenant_id' => $tenantId,
                'branch_id' => $data['branch_id'],
                'item_id' => $item->id,
                'lot_id' => $data['lot_id'] ?? null,
                'type' => $type,
                'quantity' => $quantity,
                'unit_cost' => isset($data['unit_cost']) ? (float) $data['unit_cost'] : (float) $item->unit_cost,
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'performed_by' => $actorUserId,
                'created_at' => now(),
                'direction' => $direction,
                'reason' => $data['reason'] ?? null,
            ]);

            $this->audit($tenantId, $data['branch_id'], $actorUserId, 'inventory_transaction', $txId, 'create', [
                'type' => $type,
                'direction' => $direction,
                'quantity' => $quantity,
                'new_stock' => $newStock,
            ]);

            return $txId;
        });
    }

    public function getFeaturesAndUsage(string $tenantId): array
    {
        $tenant = DB::table('tenant')->where('id', $tenantId)->first();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $rows = DB::table('feature')
            ->leftJoin('tenant_feature', function ($j) use ($tenantId) {
                $j->on('tenant_feature.feature_id', '=', 'feature.id')
                    ->where('tenant_feature.tenant_id', '=', $tenantId);
            })
            ->get([
                'feature.id',
                'feature.code',
                'feature.name',
                'feature.limit_unit',
                'feature.is_active as platform_is_active',
                'tenant_feature.enabled',
                'tenant_feature.limit_value',
                'tenant_feature.valid_until',
            ]);

        return $rows->map(function ($f) use ($tenantId, $tenant, $monthStart, $monthEnd) {
            $used = match ($f->code) {
                'branches' => DB::table('clinic_branch')->where('tenant_id', $tenantId)->where('is_active', true)->count(),
                'users' => DB::table('tenant_user')->where('tenant_id', $tenantId)->where('status', 'active')->count(),
                'providers' => DB::table('provider')->where('tenant_id', $tenantId)->where('is_active', true)->count(),
                'file_storage' => round((int) DB::table('file_object')->where('tenant_id', $tenantId)->sum('size_bytes') / (1024 * 1024), 2),
                default => (float) DB::table('usage_record')
                    ->where('tenant_id', $tenantId)
                    ->where('feature_id', $f->id)
                    ->whereBetween('period_start', [$monthStart, $monthEnd])
                    ->sum('quantity'),
            };

            $isExpired = $f->valid_until && now()->toDateString() > $f->valid_until;
            $isBlocked = ! $f->platform_is_active || ! in_array($tenant->status, ['trial', 'active'], true);
            $derivedState = $isBlocked ? 'blocked' : ($isExpired ? 'expired' : (($f->enabled ?? true) ? 'active' : 'disabled'));

            return [
                'id' => $f->id,
                'code' => $f->code,
                'name' => $f->name,
                'limit_unit' => $f->limit_unit,
                'derived_state' => $derivedState,
                'limit_value' => $f->limit_value !== null ? (float) $f->limit_value : null,
                'current_usage' => (float) $used,
                'valid_until' => $f->valid_until,
            ];
        })->all();
    }

    public function createStripeCheckoutSession(string $tenantId, string $actorUserId): array
    {
        $tenant = DB::table('tenant')->where('id', $tenantId)->first();
        if (! $tenant || ! in_array($tenant->status, ['trial', 'active'], true)) {
            throw ValidationException::withMessages(['tenant' => 'Subscription checkout is only available for trial or active tenants.']);
        }

        $sub = DB::table('tenant_subscription')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->first();

        $sessionId = 'cs_test_' . Str::random(24);
        $checkoutUrl = config('services.stripe.checkout_base_url', 'https://stripe.com') . '/' . $sessionId;

        $this->audit($tenantId, null, $actorUserId, 'tenant_subscription', $sub->id ?? $tenantId, 'stripe_checkout_redirect', [
            'stripe_session_id' => $sessionId,
            'metadata' => ['tenant_id' => $tenantId],
        ]);

        return [
            'checkout_url' => $checkoutUrl,
            'session_id' => $sessionId,
            'metadata' => ['tenant_id' => $tenantId],
        ];
    }

    public function generateReport(string $tenantId, string $reportType, array $filters, array $allowedBranches, string $actorUserId): array
    {
        $dateFrom = $filters['date_from'] ?? now()->startOfMonth()->toDateString();
        $dateTo = $filters['date_to'] ?? now()->toDateString();
        $branchId = $filters['branch_id'] ?? null;

        if ($branchId && ! in_array($branchId, $allowedBranches, true)) {
            throw ValidationException::withMessages(['branch_id' => 'Branch access denied.']);
        }

        $targetBranches = $branchId ? [$branchId] : $allowedBranches;
        $tenant = DB::table('tenant')->where('id', $tenantId)->first();

        $payload = match ($reportType) {
            'financial_summary' => $this->buildFinancialSummary($tenantId, $targetBranches, $dateFrom, $dateTo, $tenant->currency_code ?? 'USD'),
            'expense_report' => $this->buildExpenseReport($tenantId, $targetBranches, $dateFrom, $dateTo, $filters['category'] ?? null, $tenant->currency_code ?? 'USD'),
            'inventory_report' => $this->buildInventoryReport($tenantId),
            default => $this->buildOperationalReport($tenantId, $targetBranches, $dateFrom, $dateTo),
        };

        $runId = (string) Str::uuid();
        $now = now();

        DB::table('report_run')->insert([
            'id' => $runId,
            'tenant_id' => $tenantId,
            'report_type' => $reportType,
            'parameters' => json_encode($filters),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'generated_by' => $actorUserId,
            'generated_at' => $now,
            'status' => 'completed',
            'file_id' => null,
        ]);

        return [
            'report_run_id' => $runId,
            'report_type' => $reportType,
            'generated_at' => $now->toDateTimeString(),
            'currency_code' => $tenant->currency_code ?? 'USD',
            'parameters' => ['date_from' => $dateFrom, 'date_to' => $dateTo, 'branch_id' => $branchId],
            'summary' => $payload,
        ];
    }

    private function buildFinancialSummary(string $tenantId, array $branches, string $from, string $to, string $currency): array
    {
        $invoiced = (float) DB::table('patient_invoice')
            ->where('tenant_id', $tenantId)
            ->whereIn('branch_id', $branches)
            ->where('status', '!=', 'cancelled')
            ->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])
            ->sum('total_amount');

        $paymentsCollected = (float) DB::table('payment')
            ->join('patient_invoice', 'patient_invoice.id', '=', 'payment.invoice_id')
            ->where('payment.tenant_id', $tenantId)
            ->whereIn('patient_invoice.branch_id', $branches)
            ->whereBetween(DB::raw('DATE(payment.paid_at)'), [$from, $to])
            ->sum('payment.amount');

        $creditNotes = (float) DB::table('credit_note')
            ->join('patient_invoice', 'patient_invoice.id', '=', 'credit_note.invoice_id')
            ->where('credit_note.tenant_id', $tenantId)
            ->whereIn('patient_invoice.branch_id', $branches)
            ->whereBetween(DB::raw('DATE(credit_note.created_at)'), [$from, $to])
            ->sum('credit_note.amount');

        $expenses = (float) DB::table('clinic_expense')
            ->where('tenant_id', $tenantId)
            ->where(fn($q) => $q->whereIn('branch_id', $branches)->orWhereNull('branch_id'))
            ->whereBetween('expense_date', [$from, $to])
            ->sum('amount');

        $netRevenue = round($paymentsCollected - $creditNotes, 2);

        return [
            'currency_code' => $currency,
            'total_invoiced' => round($invoiced, 2),
            'payments_collected' => round($paymentsCollected, 2),
            'credit_notes_total' => round($creditNotes, 2),
            'net_revenue' => $netRevenue,
            'total_expenses' => round($expenses, 2),
            'net_cash_flow' => round($netRevenue - $expenses, 2),
        ];
    }

    private function buildExpenseReport(string $tenantId, array $branches, string $from, string $to, ?string $category, string $currency): array
    {
        $query = DB::table('clinic_expense')
            ->where('tenant_id', $tenantId)
            ->where(fn($q) => $q->whereIn('branch_id', $branches)->orWhereNull('branch_id'))
            ->whereBetween('expense_date', [$from, $to]);

        if ($category) {
            $query->where('category', $category);
        }

        $byCategory = (clone $query)
            ->select('category', DB::raw('SUM(amount) as total_amount'), DB::raw('COUNT(*) as count'))
            ->groupBy('category')
            ->get();

        return [
            'currency_code' => $currency,
            'total_expenses' => round((float) $query->sum('amount'), 2),
            'by_category' => $byCategory,
        ];
    }

    private function buildInventoryReport(string $tenantId): array
    {
        $items = DB::table('inventory_item')->where('tenant_id', $tenantId)->where('is_active', true)->get();
        $lowStock = $items->filter(fn($i) => (float) $i->current_stock <= (float) $i->reorder_point)->values();
        $expiringLots = DB::table('inventory_lot')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', now()->addDays(30)->toDateString())
            ->get();

        return [
            'active_items_count' => $items->count(),
            'low_stock_items' => $lowStock,
            'expiring_lots_within_30_days' => $expiringLots,
        ];
    }

    private function buildOperationalReport(string $tenantId, array $branches, string $from, string $to): array
    {
        $appointmentsByStatus = DB::table('appointment')
            ->where('tenant_id', $tenantId)
            ->whereIn('branch_id', $branches)
            ->whereBetween(DB::raw('DATE(starts_at)'), [$from, $to])
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        $newPatients = DB::table('patient')
            ->where('tenant_id', $tenantId)
            ->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])
            ->count();

        return [
            'appointments_by_status' => $appointmentsByStatus,
            'new_patients_count' => $newPatients,
        ];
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
