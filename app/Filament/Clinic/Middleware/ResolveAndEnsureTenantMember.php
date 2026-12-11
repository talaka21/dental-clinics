<?php

namespace App\Filament\Clinic\Middleware;


use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ResolveAndEnsureTenantMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());

        // 1. Resolve tenant from tenant_domain (is_verified + is_active)
        $domain = DB::table('tenant_domain')
            ->where('hostname', $host)
            ->where('is_verified', true)
            ->where('is_active', true)
            ->first();

        if (! $domain) {
            abort(404, 'Clinic domain not found or inactive.');
        }

        // 2. Check tenant status (only trial or active allowed)
        $tenant = DB::table('tenant')
            ->where('id', $domain->tenant_id)
            ->whereNull('deleted_at')
            ->first();

        if (! $tenant || ! in_array($tenant->status, ['trial', 'active'], true)) {
            abort(403, 'This clinic account is currently suspended or inactive.');
        }

        // Bind current tenant globally for the request & Filament panel
        app()->instance('currentTenant', $tenant);
        $request->attributes->set('tenant_id', $tenant->id);
        $request->attributes->set('tenant', $tenant);

        // 3. If user is authenticated, verify active membership in this tenant
        if (Auth::check()) {
            $user = Auth::user();

            $membership = DB::table('tenant_user')
                ->where('tenant_id', $tenant->id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if (! $membership || ! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect('/clinic/login')
                    ->withErrors(['email' => 'You do not have active access to this clinic.']);
            }
        }

        return $next($request);
    }
}
