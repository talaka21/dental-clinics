<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantFeatureService
{
    private const CONTINUOUS = ['branches', 'users', 'providers', 'file_storage'];

    public function update(string $tenantId, string $featureCode, ?float $limitValue, ?string $validUntil, ?string $userId): void
    {
        DB::transaction(function () use ($tenantId, $featureCode, $limitValue, $validUntil, $userId) {
            $feature = DB::table('feature')->where('code', $featureCode)->first();

            if (! $feature) {
                throw ValidationException::withMessages(['feature' => 'Unknown feature.']);
            }

            // valid_until applies to monthly features only (D2)
            if (in_array($featureCode, self::CONTINUOUS, true) && $validUntil !== null) {
                throw ValidationException::withMessages(['valid_until' => 'Continuous features do not use valid_until.']);
            }

            $row = DB::table('tenant_feature')
                ->where('tenant_id', $tenantId)
                ->where('feature_id', $feature->id)
                ->lockForUpdate()
                ->first();

            if (! $row) {
                throw ValidationException::withMessages(['feature' => 'Feature is not assigned to this clinic.']);
            }

            $old = ['limit_value' => $row->limit_value, 'valid_until' => $row->valid_until];
            $new = ['limit_value' => $limitValue, 'valid_until' => $validUntil];

            DB::table('tenant_feature')->where('id', $row->id)->update([
                'limit_value' => $limitValue,
                'valid_until' => $validUntil,
                'source' => 'override',
            ]);

            DB::table('audit_log')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'scope' => 'platform',
                'user_id' => $userId,
                'entity_type' => 'tenant_feature',
                'entity_id' => $row->id,
                'action' => 'update',
                'old_values' => json_encode($old),
                'new_values' => json_encode($new),
                'created_at' => now(),
            ]);
        });
    }
}
