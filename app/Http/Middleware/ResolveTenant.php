<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());

        $domain = DB::table('tenant_domain')
            ->where('hostname', $host)
            ->where('is_verified', true)
            ->where('is_active', true)
            ->first();

        if (! $domain) {
            abort(404);
        }

        $tenant = DB::table('tenant')
            ->where('id', $domain->tenant_id)
            ->whereNull('deleted_at')
            ->first();

        // trial and active only; suspended and cancelled are blocked (tenant.status is the source of truth)
        if (! $tenant || ! in_array($tenant->status, ['trial', 'active'], true)) {
            abort(403, 'Clinic access is not available.');
        }

        $request->attributes->set('tenant_id', $tenant->id);
        $request->attributes->set('tenant', $tenant);

        return $next($request);
    }
}
