<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProviderService
{
    public function create(string $tenantId, array $data, ?string $userId): string
    {
        return DB::transaction(function () use ($tenantId, $data, $userId) {
            $this->assertProviderLimit($tenantId);

            // user_id is optional, but if given it must be an active member of this clinic (US-ADM-08)
            if (! empty($data['user_id'])) {
                $isMember = DB::table('tenant_user')
                    ->where('tenant_id', $tenantId)
                    ->where('user_id', $data['user_id'])
                    ->where('status', 'active')
                    ->exists();

                if (! $isMember) {
                    throw ValidationException::withMessages(['user_id' => 'Linked user must be an active member of this clinic.']);
                }

                if (DB::table('provider')->where('tenant_id', $tenantId)->where('user_id', $data['user_id'])->exists()) {
                    throw ValidationException::withMessages(['user_id' => 'This user is already linked to a provider.']);
                }
            }

            $id = (string) Str::uuid();

            DB::table('provider')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'user_id' => $data['user_id'] ?: null,
                'provider_type' => $data['provider_type'],
                'specialty' => $data['specialty'] ?? null,
                'license_number' => $data['license_number'] ?? null,
                'is_active' => $data['is_active'] ?? true,
                'created_at' => now(),
            ]);

            $this->audit($tenantId, $userId, 'create', $id, ['provider_type' => $data['provider_type']]);

            return $id;
        });
    }
    public function deactivate(string $tenantId, string $providerId, ?string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $providerId, $actorUserId) {
            $provider = DB::table('provider')
                ->where('id', $providerId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $provider || ! $provider->is_active) {
                throw ValidationException::withMessages(['provider' => 'Provider is already inactive or not found.']);
            }

            DB::table('provider')->where('id', $providerId)->update(['is_active' => false]);

            $this->audit($tenantId, $actorUserId, 'deactivate', $providerId, ['is_active' => false]);
        });
    }

    public function activate(string $tenantId, string $providerId, ?string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $providerId, $actorUserId) {
            $provider = DB::table('provider')
                ->where('id', $providerId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $provider || $provider->is_active) {
                throw ValidationException::withMessages(['provider' => 'Provider is already active or not found.']);
            }

            $this->assertProviderLimit($tenantId);

            DB::table('provider')->where('id', $providerId)->update(['is_active' => true]);

            $this->audit($tenantId, $actorUserId, 'activate', $providerId, ['is_active' => true]);
        });
    }

    private function assertProviderLimit(string $tenantId): void
    {
        $feature = DB::table('feature')->where('code', 'providers')->first();
        $tf = $feature ? DB::table('tenant_feature')
            ->where('tenant_id', $tenantId)
            ->where('feature_id', $feature->id)
            ->lockForUpdate()
            ->first() : null;

        if (! $tf) {
            throw ValidationException::withMessages(['provider_type' => 'Provider limit is not set for this clinic.']);
        }

        if ($tf->limit_value !== null) {
            $active = DB::table('provider')->where('tenant_id', $tenantId)->where('is_active', true)->count();

            if ($active + 1 > (float) $tf->limit_value) {
                throw ValidationException::withMessages(['provider_type' => 'Provider limit reached for this clinic.']);
            }
        }
    }

    private function audit(string $tenantId, ?string $userId, string $action, string $entityId, array $new): void
    {
        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'tenant',
            'user_id' => $userId,
            'entity_type' => 'provider',
            'entity_id' => $entityId,
            'action' => $action,
            'new_values' => json_encode($new),
            'created_at' => now(),
        ]);
    }
}
