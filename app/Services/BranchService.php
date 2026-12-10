<?php

namespace App\Services;

use App\Models\ClinicBranch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BranchService
{
    public function create(string $tenantId, array $data, ?string $userId): ClinicBranch
    {
        return DB::transaction(function () use ($tenantId, $data, $userId) {
            // UC110: check the branches limit before creating (US-ADM-05 Scenario 1)
            $feature = DB::table('feature')->where('code', 'branches')->first();
            $tf = $feature ? DB::table('tenant_feature')
                ->where('tenant_id', $tenantId)
                ->where('feature_id', $feature->id)
                ->lockForUpdate()
                ->first() : null;

            if (! $tf || ! $feature->is_active) {
                throw ValidationException::withMessages(['code' => 'Branch creation is not available for this clinic.']);
            }

            if ($tf->limit_value !== null) {
                $active = DB::table('clinic_branch')
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->count();

                if ($active + 1 > (float) $tf->limit_value) {
                    throw ValidationException::withMessages(['code' => 'Branch limit reached for this clinic.']);
                }
            }

            $branch = ClinicBranch::create([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'code' => $data['code'],
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'timezone' => $data['timezone'] ?: null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            DB::table('audit_log')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'scope' => 'tenant',
                'branch_id' => $branch->id,
                'user_id' => $userId,
                'entity_type' => 'clinic_branch',
                'entity_id' => $branch->id,
                'action' => 'create',
                'new_values' => json_encode(['code' => $branch->code, 'name' => $branch->name]),
                'created_at' => now(),
            ]);

            return $branch;
        });
    }
}
