<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantLifecycleService
{
    private const TRANSITIONS = [
        'suspend'    => ['from' => ['trial', 'active'],              'to' => 'suspended', 'revoke' => true],
        'reactivate' => ['from' => ['suspended'],                    'to' => 'active',    'revoke' => false],
        'activate'   => ['from' => ['trial'],                        'to' => 'active',    'revoke' => false],
        'cancel'     => ['from' => ['trial', 'active', 'suspended'], 'to' => 'cancelled', 'revoke' => true],
    ];

    public function change(string $tenantId, string $action, ?string $userId, ?string $reason = null): void
    {
        $rule = self::TRANSITIONS[$action] ?? null;
        if (! $rule) {
            throw ValidationException::withMessages(['action' => 'Unknown action.']);
        }

        DB::transaction(function () use ($tenantId, $action, $rule, $userId, $reason) {
            $tenant = DB::table('tenant')->where('id', $tenantId)->lockForUpdate()->first();

            if (! $tenant || $tenant->deleted_at !== null) {
                throw ValidationException::withMessages(['tenant' => 'Clinic not found.']);
            }

            if (! in_array($tenant->status, $rule['from'], true)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot {$action} a clinic with status {$tenant->status}.",
                ]);
            }

            DB::table('tenant')->where('id', $tenantId)->update([
                'status'     => $rule['to'],
                'updated_at' => now(),
            ]);

            if ($rule['revoke']) {
                DB::table('user_session')
                    ->where('tenant_id', $tenantId)
                    ->whereNull('revoked_at')
                    ->update(['revoked_at' => now()]);

                // نشيل توكنات Sanctum المرتبطة بجلسات هالعيادة (إن كان بتخزنيها بجدول personal_access_tokens)
                // يتم الاعتماد أساساً على فحص revoked_at بكل طلب (tenant.session middleware).
            }

            $this->audit($tenantId, $userId, $tenant->id, $action,
                ['status' => $tenant->status],
                ['status' => $rule['to'], 'reason' => $reason]
            );
        });
    }

    public function archive(string $tenantId, ?string $userId): void
    {
        DB::transaction(function () use ($tenantId, $userId) {
            $tenant = DB::table('tenant')->where('id', $tenantId)->lockForUpdate()->first();

            if (! $tenant || $tenant->deleted_at !== null) {
                throw ValidationException::withMessages(['tenant' => 'Clinic not found.']);
            }
            if ($tenant->status !== 'cancelled') {
                throw ValidationException::withMessages(['status' => 'Only cancelled clinics can be archived.']);
            }

            DB::table('tenant')->where('id', $tenantId)->update(['deleted_at' => now()]);

            $this->audit($tenantId, $userId, $tenantId, 'archive', ['deleted_at' => null], ['deleted_at' => now()->toDateTimeString()]);
        });
    }

    private function audit(string $tenantId, ?string $userId, string $entityId, string $action, array $old, array $new): void
    {
        DB::table('audit_log')->insert([
            'id'          => (string) Str::uuid(),
            'tenant_id'   => $tenantId,
            'scope'       => 'platform',
            'user_id'     => $userId,
            'entity_type' => 'tenant',
            'entity_id'   => $entityId,
            'action'      => $action,
            'old_values'  => json_encode($old),
            'new_values'  => json_encode($new),
            'created_at'  => now(),
        ]);
    }
}
