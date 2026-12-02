<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        $tenantId = $request->attributes->get('tenant_id');

        // Token must be a tenant token, and must belong to the tenant of THIS hostname
        if (! $user || ! $token || ! $token->can('tenant') || ! $tenantId) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $tokenTenant = str_replace('tenant:', '', (string) $token->name);

        if ($tokenTenant !== (string) $tenantId) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $session = DB::table('user_session')
            ->where('user_id', $user->id)
            ->where('session_scope', 'tenant')
            ->where('tenant_id', $tenantId)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $session) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $request->attributes->set('tenant_session_id', $session->id);

        return $next($request);
    }
}
