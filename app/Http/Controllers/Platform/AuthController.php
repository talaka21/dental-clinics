<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AppUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $generic = fn () => response()->json(['message' => 'Invalid credentials.'], 401);

        $user = DB::table('app_user')->where('email', $data['email'])->first();

        if (! $user || ! $user->is_active || $user->deleted_at || ! Hash::check($data['password'], $user->password_hash)) {
            return $generic();
        }

        $isPlatformOwner = DB::table('user_role')
            ->join('role', 'role.id', '=', 'user_role.role_id')
            ->whereNull('user_role.tenant_id')
            ->where('user_role.user_id', $user->id)
            ->where('role.name', 'Platform Owner')
            ->exists();

        if (! $isPlatformOwner) {
            return $generic();
        }

        $sessionId = (string) Str::uuid();

        DB::table('user_session')->insert([
            'id' => $sessionId,
            'user_id' => $user->id,
            'tenant_id' => null,
            'branch_id' => null,
            'session_scope' => 'platform',
            'refresh_token_hash' => hash('sha256', Str::random(64)),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'expires_at' => now()->addHours(8),
            'created_at' => now(),
        ]);

        DB::table('app_user')->where('id', $user->id)->update(['last_login_at' => now()]);

        $appUser = AppUser::find($user->id);
        $token = $appUser->createToken('platform', ['platform'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'session_id' => $sessionId,
            'scope' => 'platform',
        ]);
    }
public function logout(Request $request): JsonResponse
{
    DB::table('user_session')
        ->where('user_id', $request->user()->id)
        ->where('session_scope', 'platform')
        ->whereNull('revoked_at')
        ->update(['revoked_at' => now()]);

    $request->user()->currentAccessToken()->delete();

    return response()->json(['message' => 'Logged out.']);
}
}
