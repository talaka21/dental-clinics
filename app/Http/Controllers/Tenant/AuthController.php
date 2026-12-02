<?php

namespace App\Http\Controllers\Tenant;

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

        $tenantId = $request->attributes->get('tenant_id');
        $generic = fn () => response()->json(['message' => 'Invalid credentials.'], 401);

        $user = DB::table('app_user')->where('email', $data['email'])->first();

        if (! $user || ! $user->is_active || $user->deleted_at || ! Hash::check($data['password'], $user->password_hash)) {
            return $generic();
        }

        // Must be an active member of THIS tenant (US-ADM-01 Scenario 3)
        $membership = DB::table('tenant_user')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if (! $membership) {
            return $generic();
        }

        $sessionId = (string) Str::uuid();

        DB::table('user_session')->insert([
            'id' => $sessionId,
            'user_id' => $user->id,
            'tenant_id' => $tenantId,
            'branch_id' => null,
            'session_scope' => 'tenant',
            'refresh_token_hash' => hash('sha256', Str::random(64)),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'expires_at' => now()->addHours(8),
            'created_at' => now(),
        ]);

        DB::table('app_user')->where('id', $user->id)->update(['last_login_at' => now()]);

        $token = AppUser::find($user->id)
            ->createToken('tenant:' . $tenantId, ['tenant'])
            ->plainTextToken;

        return response()->json([
            'token' => $token,
            'session_id' => $sessionId,
            'scope' => 'tenant',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        DB::table('user_session')
            ->where('user_id', $request->user()->id)
            ->where('session_scope', 'tenant')
            ->where('tenant_id', $request->attributes->get('tenant_id'))
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}
