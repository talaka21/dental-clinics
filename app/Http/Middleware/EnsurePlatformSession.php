<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if (! $user || ! $token || ! $token->can('platform')) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $session = DB::table('user_session')
            ->where('user_id', $user->id)
            ->where('session_scope', 'platform')
            ->whereNull('tenant_id')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('created_at')
            ->first();

        if (! $session) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $request->attributes->set('platform_session_id', $session->id);

        return $next($request);
    }
}
