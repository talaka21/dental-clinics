<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
                $host = strtolower(request()->getHost());
        if ($host !== '127.0.0.1' && $host !== 'localhost') {
            $tenant = \Illuminate\Support\Facades\DB::table('tenant_domain')
                ->join('tenant', 'tenant.id', '=', 'tenant_domain.tenant_id')
                ->where('tenant_domain.hostname', $host)
                ->where('tenant_domain.is_verified', true)
                ->where('tenant_domain.is_active', true)
                ->whereIn('tenant.status', ['trial', 'active'])
                ->whereNull('tenant.deleted_at')
                ->select('tenant.*')
                ->first();

            if ($tenant) {
                app()->instance('currentTenant', $tenant);
            }
        }

    }
}
