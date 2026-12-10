<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StaffService
{
    public function create(string $tenantId, array $data, string $roleId, array $branchIds, ?string $userId): string
    {
        return DB::transaction(function () use ($tenantId, $data, $roleId, $branchIds, $userId) {
            $this->assertUserLimit($tenantId);

            $now = now();

            // Role must be a system role or belong to this tenant, and never platform scope
            $role = DB::table('role')
                ->where('id', $roleId)
                ->where('role_scope', 'tenant')
                ->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId))
                ->first();

            if (! $role) {
                throw ValidationException::withMessages(['role_id' => 'Invalid role for this clinic.']);
            }

            // Branches must belong to this tenant
            $validBranches = DB::table('clinic_branch')
                ->where('tenant_id', $tenantId)
                ->whereIn('id', $branchIds)
                ->pluck('id')
                ->all();

            if (count($validBranches) !== count(array_unique($branchIds))) {
                throw ValidationException::withMessages(['branch_ids' => 'Invalid branch selection.']);
            }

            $existing = DB::table('app_user')->where('email', $data['email'])->first();

            if ($existing) {
                $userId = $existing->id;
                $isPlatform = DB::table('user_role')
                    ->join('role', 'role.id', '=', 'user_role.role_id')
                    ->whereNull('user_role.tenant_id')
                    ->where('user_role.user_id', $userId)
                    ->exists();

                if ($isPlatform) {
                    throw ValidationException::withMessages(['email' => 'This account cannot be added to a clinic.']);
                }
            } else {
                $userId = (string) Str::uuid();
                DB::table('app_user')->insert([
                    'id' => $userId,
                    'email' => $data['email'],
                    'password_hash' => Hash::make($data['password']),
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if (DB::table('tenant_user')->where('tenant_id', $tenantId)->where('user_id', $userId)->exists()) {
                throw ValidationException::withMessages(['email' => 'User is already a member of this clinic.']);
            }

            DB::table('tenant_user')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'status' => 'active',
                'joined_at' => $now,
            ]);

            foreach ($branchIds as $branchId) {
                DB::table('user_branch')->insert([
                    'user_id' => $userId,
                    'branch_id' => $branchId,
                    'tenant_id' => $tenantId,
                ]);
            }

            DB::table('user_role')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'role_id' => $roleId,
                'branch_id' => null,
                'assigned_by' => $userId,
                'assigned_at' => $now,
            ]);

            $this->audit($tenantId, $userId, 'create', ['email' => $data['email'], 'role_id' => $roleId]);

            return $userId;
        });
    }

    public function deactivate(string $tenantId, string $memberUserId, ?string $actorId): void
    {
        DB::transaction(function () use ($tenantId, $memberUserId, $actorId) {
            // Only tenant_user changes; app_user.is_active stays untouched (US-ADM-02 Scenario 5)
            DB::table('tenant_user')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $memberUserId)
                ->update(['status' => 'inactive']);

            $this->audit($tenantId, $actorId, 'deactivate', ['user_id' => $memberUserId]);
        });
    }

    private function assertUserLimit(string $tenantId): void
    {
        $feature = DB::table('feature')->where('code', 'users')->first();
        $tf = $feature ? DB::table('tenant_feature')
            ->where('tenant_id', $tenantId)
            ->where('feature_id', $feature->id)
            ->lockForUpdate()
            ->first() : null;

        if (! $tf) {
            throw ValidationException::withMessages(['email' => 'User limit is not set for this clinic.']);
        }

        if ($tf->limit_value !== null) {
            $active = DB::table('tenant_user')->where('tenant_id', $tenantId)->where('status', 'active')->count();

            if ($active + 1 > (float) $tf->limit_value) {
                throw ValidationException::withMessages(['email' => 'User limit reached for this clinic.']);
            }
        }
    }

    private function audit(string $tenantId, ?string $userId, string $action, array $new): void
    {
        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'tenant',
            'user_id' => $userId,
            'entity_type' => 'tenant_user',
            'entity_id' => $userId,
            'action' => $action,
            'new_values' => json_encode($new),
            'created_at' => now(),
        ]);
    }

    public function activate(string $tenantId, string $memberUserId, ?string $actorId): void
{
    DB::transaction(function () use ($tenantId, $memberUserId, $actorId) {
        $this->assertUserLimit($tenantId);

        DB::table('tenant_user')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $memberUserId)
            ->update(['status' => 'active']);

        $this->audit($tenantId, $actorId, 'activate', ['user_id' => $memberUserId]);
    });
}
}
