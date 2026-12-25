<?php

namespace App\Console\Commands;

use App\Services\FinancialManagementService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RunScheduledTasksCommand extends Command
{
    protected $signature = 'dentalos:run-scheduled-tasks';
    protected $description = 'Run inventory expiry, reorder alerts, usage threshold notifications, and subscription reconciliation (US-SCH-01..08)';

    public function handle(FinancialManagementService $fin): int
    {
        $now = now();
        $today = $now->toDateString();

        $expiredLots = $this->processInventoryExpiry($now, $today);
        $reorderAlerts = $this->processInventoryReorder($now, $today);
        $usageAlerts = $this->processUsageNotifications($fin, $now);
        $reconciledSubs = $this->reconcileSubscriptions($now, $today);

        $this->info("Completed: expired_lots={$expiredLots}, reorder_alerts={$reorderAlerts}, usage_alerts={$usageAlerts}, reconciled_subs={$reconciledSubs}");
        return self::SUCCESS;
    }

    private function processInventoryExpiry($now, string $today): int
    {
        $expiredCount = DB::table('inventory_lot')
            ->where('status', 'available')
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', $today)
            ->update(['status' => 'expired']);

        $lots = DB::table('inventory_lot')
            ->join('inventory_item', 'inventory_item.id', '=', 'inventory_lot.item_id')
            ->whereIn('inventory_lot.status', ['available', 'expired'])
            ->whereNotNull('inventory_lot.expiry_date')
            ->where('inventory_lot.quantity', '>', 0)
            ->get([
                'inventory_lot.id',
                'inventory_lot.tenant_id',
                'inventory_lot.lot_number',
                'inventory_lot.expiry_date',
                'inventory_lot.status',
                'inventory_item.name as item_name',
                'inventory_item.expiry_alert_days',
            ]);

        foreach ($lots as $lot) {
            $alertDays = (int) ($lot->expiry_alert_days ?: 30);
            $cutoff = $now->copy()->addDays($alertDays)->toDateString();
            if ($lot->expiry_date > $cutoff) {
                continue;
            }

            $recipients = $this->usersWithAnyPermission($lot->tenant_id, ['inventory.lot.manage', 'inventory.item.manage']);
            foreach ($recipients as $userId) {
                $this->notifyOnce(
                    $lot->tenant_id,
                    $userId,
                    "lot_expiry:{$lot->id}:{$userId}:{$today}",
                    'inventory_expiry',
                    'Inventory Lot Expiry Alert',
                    "Lot {$lot->lot_number} ({$lot->item_name}) expires on {$lot->expiry_date} (status: {$lot->status}).",
                    $now
                );
            }
        }

        return $expiredCount;
    }

    private function processInventoryReorder($now, string $today): int
    {
        $items = DB::table('inventory_item')
            ->where('is_active', true)
            ->where('reorder_point', '>', 0)
            ->whereColumn('current_stock', '<=', 'reorder_point')
            ->get();

        $alerts = 0;
        foreach ($items as $item) {
            $recipients = $this->usersWithAnyPermission($item->tenant_id, ['inventory.item.manage']);
            foreach ($recipients as $userId) {
                if ($this->notifyOnce(
                    $item->tenant_id,
                    $userId,
                    "item_reorder:{$item->id}:{$userId}:{$today}",
                    'inventory_reorder',
                    'Low Stock Reorder Alert',
                    "Item {$item->name} ({$item->sku}) stock ({$item->current_stock}) reached reorder point ({$item->reorder_point}).",
                    $now
                )) {
                    $alerts++;
                }
            }
        }

        return $alerts;
    }

    private function processUsageNotifications(FinancialManagementService $fin, $now): int
    {
        $monthKey = $now->format('Y-m');
        $tenants = DB::table('tenant')->whereIn('status', ['trial', 'active'])->pluck('id');
        $alerts = 0;

        foreach ($tenants as $tenantId) {
            $features = $fin->getFeaturesAndUsage($tenantId);
            $admins = $this->usersWithAnyPermission($tenantId, ['feature.view', 'user.manage']);

            foreach ($features as $f) {
                if ($f['limit_value'] === null || (float) $f['limit_value'] <= 0) {
                    continue;
                }
                $ratio = (float) $f['current_usage'] / (float) $f['limit_value'];
                if ($ratio < 0.8) {
                    continue;
                }

                $pct = (int) round($ratio * 100);
                foreach ($admins as $userId) {
                    if ($this->notifyOnce(
                        $tenantId,
                        $userId,
                        "usage_threshold:{$f['code']}:{$userId}:{$monthKey}",
                        'usage_threshold',
                        'Plan Usage Threshold Alert',
                        "Feature {$f['name']} usage reached {$pct}% ({$f['current_usage']} / {$f['limit_value']}).",
                        $now
                    )) {
                        $alerts++;
                    }
                }
            }
        }

        return $alerts;
    }

    private function reconcileSubscriptions($now, string $today): int
    {
        $subs = DB::table('tenant_subscription')
            ->whereIn('status', ['trial', 'active'])
            ->whereNotNull('period_end')
            ->where('period_end', '<', $today)
            ->get();

        $updated = 0;
        foreach ($subs as $sub) {
            $recentPaid = DB::table('tenant_payment_event')
                ->where('tenant_id', $sub->tenant_id)
                ->where('provider', 'stripe')
                ->where('status', 'processed')
                ->whereIn('event_type', ['checkout.session.completed', 'invoice.paid'])
                ->where('processed_at', '>=', $sub->period_end)
                ->exists();

            if ($recentPaid) {
                DB::table('tenant_subscription')->where('id', $sub->id)->update([
                    'status' => 'active',
                    'period_start' => $today,
                    'period_end' => $now->copy()->addMonth()->toDateString(),
                ]);
            } else {
                DB::table('tenant_subscription')->where('id', $sub->id)->update([
                    'status' => 'past_due',
                ]);
            }
            $updated++;
        }

        return $updated;
    }

    private function usersWithAnyPermission(string $tenantId, array $permCodes): array
    {
        return DB::table('user_role')
            ->join('tenant_user', function ($j) use ($tenantId) {
                $j->on('tenant_user.user_id', '=', 'user_role.user_id')
                  ->where('tenant_user.tenant_id', '=', $tenantId)
                  ->where('tenant_user.status', '=', 'active');
            })
            ->join('role_permission', 'role_permission.role_id', '=', 'user_role.role_id')
            ->join('permission', 'permission.id', '=', 'role_permission.permission_id')
            ->where('user_role.tenant_id', $tenantId)
            ->whereIn('permission.code', $permCodes)
            ->distinct()
            ->pluck('user_role.user_id')
            ->all();
    }

    private function notifyOnce(string $tenantId, string $userId, string $dedupeKey, string $type, string $subject, string $body, $now): bool
    {
        $exists = DB::table('notification')
            ->where('tenant_id', $tenantId)
            ->where('dedupe_key', $dedupeKey)
            ->exists();

        if ($exists) {
            return false;
        }

        DB::table('notification')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'recipient_user_id' => $userId,
            'patient_id' => null,
            'appointment_id' => null,
            'dedupe_key' => $dedupeKey,
            'channel' => 'in_app',
            'notification_type' => $type,
            'subject' => $subject,
            'body' => $body,
            'status' => 'sent',
            'scheduled_at' => $now,
            'sent_at' => $now,
            'read_at' => null,
            'error_message' => null,
            'created_at' => $now,
            'recipient_key' => $userId,
            'retry_count' => 0,
        ]);

        return true;
    }
}