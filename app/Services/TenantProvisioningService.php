<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantProvisioningService
{
    public function create(array $data, string $planId, int $trialDays = 14): string
    {
        return DB::transaction(function () use ($data, $planId, $trialDays) {
            $tenantId = (string) Str::uuid();
            $now = now();

            if (DB::table('tenant')->where('tenant_code', $data['tenant_code'])->exists()) {
                throw new \DomainException('Tenant code is already in use.');
            }

            DB::table('tenant')->insert([
                'id' => $tenantId,
                'tenant_code' => $data['tenant_code'],
                'name' => $data['name'],
                'legal_name' => $data['legal_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'country_code' => $data['country_code'],
                'timezone' => $data['timezone'],
                'currency_code' => $data['currency_code'],
                'status' => 'trial',
                'stripe_customer_id' => $data['stripe_customer_id'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('tenant_subscription')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'plan_id' => $planId,
                'status' => 'trialing',
                'period_start' => $now->toDateString(),
                'period_end' => $now->copy()->addDays($trialDays)->toDateString(),
                'created_at' => $now,
                'current_tenant_key' => $tenantId,
            ]);

            $planFeatures = DB::table('plan_feature')
                ->join('feature', 'feature.id', '=', 'plan_feature.feature_id')
                ->where('plan_feature.plan_id', $planId)
                ->whereIn('feature.code', ['branches', 'users', 'providers', 'file_storage'])
                ->get(['plan_feature.feature_id', 'plan_feature.limit_value']);

            foreach ($planFeatures as $pf) {
                DB::table('tenant_feature')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'feature_id' => $pf->feature_id,
                    'enabled' => true,
                    'limit_value' => $pf->limit_value,
                    'valid_until' => null,
                    'source' => 'plan',
                ]);
            }

            if (! empty($data['admin'])) {
                $admin = $data['admin'];

                $userId = DB::table('app_user')->where('email', $admin['email'])->value('id');

                if (! $userId) {
                    $userId = (string) Str::uuid();
                    DB::table('app_user')->insert([
                        'id' => $userId,
                        'email' => $admin['email'],
                        'password_hash' => Hash::make($admin['password']),
                        'first_name' => $admin['first_name'],
                        'last_name' => $admin['last_name'],
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                DB::table('tenant_user')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'user_id' => $userId,
                    'status' => 'active',
                    'joined_at' => $now,
                ]);

                $adminRoleId = DB::table('role')
                    ->whereNull('tenant_id')
                    ->where('name', 'Admin')
                    ->value('id');

                DB::table('user_role')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'user_id' => $userId,
                    'role_id' => $adminRoleId,
                    'branch_id' => null,
                    'assigned_by' => null,
                    'assigned_at' => $now,
                ]);
            }

                       if (! empty($data['hostname'])) {
                $hostname = strtolower(trim($data['hostname']));

                if (DB::table('tenant_domain')->where('hostname', $hostname)->exists()) {
                    throw new \DomainException('Domain is already in use.');
                }

                DB::table('tenant_domain')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'hostname' => $hostname,
                    'domain_type' => 'custom',
                    'is_primary' => true,
                    'is_verified' => true,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            return $tenantId;
        });
    }
}
