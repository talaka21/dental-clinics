<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\TenantDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TenantDomainService
{
    public function add(Tenant $tenant, string $hostname, string $scope = 'platform', ?string $userId = null): TenantDomain
    {
        $hostname = strtolower(trim($hostname));

        if (! preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9-]{2,63}$|^[a-z0-9-]+\.localhost$/', $hostname)) {
            throw ValidationException::withMessages(['hostname' => 'Invalid hostname.']);
        }

        if (TenantDomain::where('hostname', $hostname)->exists()) {
            throw ValidationException::withMessages(['hostname' => 'Hostname already in use.']);
        }

        return DB::transaction(function () use ($tenant, $hostname, $scope, $userId) {
            $domain = TenantDomain::create([
                'tenant_id'          => $tenant->id,
                'hostname'           => $hostname,
                'domain_type'        => 'custom',
                'is_primary'         => false,
                'is_verified'        => false,
                'is_active'          => false,
                'verification_token' => Str::random(40),
            ]);

            $this->audit($tenant, $scope, $userId, $domain, 'create', null, $domain->only(['hostname', 'is_verified', 'is_active']));

            return $domain;
        });
    }

    public function verify(TenantDomain $domain, string $scope = 'platform', ?string $userId = null): TenantDomain
    {
        // Real verification is a DNS TXT record (outside this doc's scope).
        // Local .localhost domains are accepted directly in the local/testing environments.
        if (! $this->checkOwnership($domain)) {
            throw ValidationException::withMessages(['hostname' => 'Verification record not found.']);
        }

        return DB::transaction(function () use ($domain, $scope, $userId) {
            $old = $domain->only(['is_verified']);
            $domain->update(['is_verified' => true]);
            $this->audit($domain->tenant, $scope, $userId, $domain, 'verify', $old, ['is_verified' => true]);
            return $domain;
        });
    }

    public function activate(TenantDomain $domain, string $scope = 'platform', ?string $userId = null): TenantDomain
    {
        if (! $domain->is_verified) {
            throw ValidationException::withMessages(['domain' => 'Domain must be verified before activation.']);
        }

        return DB::transaction(function () use ($domain, $scope, $userId) {
            $domain->update(['is_active' => true]);
            $this->audit($domain->tenant, $scope, $userId, $domain, 'activate', ['is_active' => false], ['is_active' => true]);
            return $domain;
        });
    }

    public function deactivate(TenantDomain $domain, string $scope = 'platform', ?string $userId = null): TenantDomain
    {
        return DB::transaction(function () use ($domain, $scope, $userId) {
            // A primary domain cannot be deactivated
            if ($domain->is_primary) {
                throw ValidationException::withMessages(['domain' => 'Set another primary domain first.']);
            }
            $domain->update(['is_active' => false]);
            $this->audit($domain->tenant, $scope, $userId, $domain, 'deactivate', ['is_active' => true], ['is_active' => false]);
            return $domain;
        });
    }

    public function setPrimary(TenantDomain $domain, string $scope = 'platform', ?string $userId = null): TenantDomain
    {
        if (! $domain->is_verified || ! $domain->is_active) {
            throw ValidationException::withMessages(['domain' => 'Primary domain must be verified and active.']);
        }

        return DB::transaction(function () use ($domain, $scope, $userId) {
            // Clear the old primary first (unique on primary_tenant_key)
            TenantDomain::where('tenant_id', $domain->tenant_id)
                ->where('is_primary', true)
                ->where('id', '!=', $domain->id)
                ->update(['is_primary' => false, 'primary_tenant_key' => null]);

            $domain->update(['is_primary' => true, 'primary_tenant_key' => $domain->tenant_id]);
            $this->audit($domain->tenant, $scope, $userId, $domain, 'set_primary', null, ['is_primary' => true]);
            return $domain;
        });
    }

    private function checkOwnership(TenantDomain $domain): bool
    {
        if (str_ends_with($domain->hostname, '.localhost') && app()->environment('local', 'testing')) {
            return true;
        }

        $records = @dns_get_record('_dental-verify.' . $domain->hostname, DNS_TXT) ?: [];
        foreach ($records as $r) {
            if (($r['txt'] ?? null) === $domain->verification_token) {
                return true;
            }
        }
        return false;
    }

    private function audit(Tenant $tenant, string $scope, ?string $userId, TenantDomain $domain, string $action, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'tenant_id'   => $tenant->id,
            'scope'       => $scope,
            'user_id'     => $userId,
            'entity_type' => 'tenant_domain',
            'entity_id'   => $domain->id,
            'action'      => $action,
            'old_values'  => $old,
            'new_values'  => $new,
        ]);
    }
}
