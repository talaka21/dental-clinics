<?php

namespace App\Filament\Platform\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $isOwner = $user && DB::table('user_role')
            ->join('role', 'role.id', '=', 'user_role.role_id')
            ->whereNull('user_role.tenant_id')
            ->where('user_role.user_id', $user->id)
            ->where('role.name', 'Platform Owner')
            ->exists();

        abort_unless($isOwner, 403);

        return $next($request);
    }
}
