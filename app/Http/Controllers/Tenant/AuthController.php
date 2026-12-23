<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AppUser;
use App\Services\TotpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const CHALLENGE_TTL_SECONDS = 120;

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $tenantId = $request->attributes->get('tenant_id');
        $generic = fn() => response()->json(['message' => 'Invalid credentials.'], 401);

        $user = DB::table('app_user')->where('email', $data['email'])->first();

        if (! $user || ! $user->is_active || $user->deleted_at || ! Hash::check($data['password'], $user->password_hash)) {
            return $generic();
        }

        $membership = DB::table('tenant_user')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if (! $membership) {
            return $generic();
        }

        // OTP gate (US-ADM-01 Scenario 2)
        if (($user->otp_enabled ?? false) && ! empty($user->otp_secret)) {
            $challengeToken = $this->createChallenge($user->id, $tenantId);

            return response()->json([
                'message' => 'OTP required.',
                'otp_required' => true,
                'challenge_token' => $challengeToken,
                'expires_in' => self::CHALLENGE_TTL_SECONDS,
            ], 202);
        }

        return $this->issueSession($request, $user->id, $tenantId);
    }

    public function verifyOtp(Request $request, TotpService $totp): JsonResponse
    {
        $data = $request->validate([
            'challenge_token' => ['required', 'string', 'size:64'],
            'code' => ['required', 'string', 'max:20'],
        ]);

        $tenantId = $request->attributes->get('tenant_id');
        $tokenHash = hash('sha256', $data['challenge_token']);

        $challenge = DB::table('login_challenge')
            ->where('token_hash', $tokenHash)
            ->where('tenant_id', $tenantId)
            ->first();

        if (! $challenge || $challenge->used_at !== null || now()->greaterThan($challenge->expires_at)) {
            throw ValidationException::withMessages(['challenge_token' => 'Invalid or expired login challenge.']);
        }

        // استهلاك التحدي بشكل ذري قبل التحقق من الكود
        $consumed = DB::table('login_challenge')
            ->where('id', $challenge->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        if ($consumed !== 1) {
            throw ValidationException::withMessages(['challenge_token' => 'Invalid or expired login challenge.']);
        }

        $totp->verifyLogin($challenge->user_id, $data['code']);

        $membership = DB::table('tenant_user')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $challenge->user_id)
            ->where('status', 'active')
            ->first();

        if (! $membership) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        return $this->issueSession($request, $challenge->user_id, $tenantId);
    }

    public function otpSetup(Request $request, TotpService $totp): JsonResponse
    {
        $user = $request->user();
        $result = $totp->beginSetup($user->id, $user->email);

        return response()->json([
            'message' => 'Scan the QR or enter the secret, then confirm with a code.',
            'secret' => $result['secret'],
            'otpauth_url' => $result['otpauth_url'],
        ]);
    }

    public function otpConfirm(Request $request, TotpService $totp): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);

        $recovery = $totp->confirmSetup($request->user()->id, $data['code']);

        return response()->json([
            'message' => 'OTP enabled. Save these recovery codes now; they will not be shown again.',
            'recovery_codes' => $recovery,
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

    private function createChallenge(string $userId, string $tenantId): string
    {
        DB::table('login_challenge')
            ->where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $token = bin2hex(random_bytes(32));

        DB::table('login_challenge')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $userId,
            'tenant_id' => $tenantId,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addSeconds(self::CHALLENGE_TTL_SECONDS),
            'used_at' => null,
            'created_at' => now(),
        ]);

        return $token;
    }

    private function issueSession(Request $request, string $userId, string $tenantId): JsonResponse
    {
        $sessionId = (string) Str::uuid();

        DB::table('user_session')->insert([
            'id' => $sessionId,
            'user_id' => $userId,
            'tenant_id' => $tenantId,
            'branch_id' => null,
            'session_scope' => 'tenant',
            'refresh_token_hash' => hash('sha256', Str::random(64)),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'expires_at' => now()->addHours(8),
            'created_at' => now(),
        ]);

        DB::table('app_user')->where('id', $userId)->update(['last_login_at' => now()]);

        $token = AppUser::find($userId)
            ->createToken('tenant:' . $tenantId, ['tenant'])
            ->plainTextToken;

        return response()->json([
            'token' => $token,
            'session_id' => $sessionId,
            'scope' => 'tenant',
        ]);
    }
    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $tenantId = $request->attributes->get('tenant_id');

        $user = DB::table('app_user')->where('email', $data['email'])->first();
        $isMember = $user && DB::table('tenant_user')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();

        if ($user && $user->is_active && $isMember) {
            DB::table('password_reset_token')
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            $token = bin2hex(random_bytes(32));

            DB::table('password_reset_token')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(20),
                'used_at' => null,
                'created_at' => now(),
            ]);
                        \Illuminate\Support\Facades\Mail::to($user->email)->queue(new \App\Mail\PasswordResetMail($token));


        }

        return response()->json(['message' => 'If the account exists, a reset link has been sent.']);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'size:64'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ]);

        $record = DB::table('password_reset_token')
            ->where('token_hash', hash('sha256', $data['token']))
            ->first();

        if (! $record || $record->used_at !== null || now()->greaterThan($record->expires_at)) {
            throw ValidationException::withMessages(['token' => 'Invalid or expired reset token.']);
        }

        $consumed = DB::table('password_reset_token')
            ->where('id', $record->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        if ($consumed !== 1) {
            throw ValidationException::withMessages(['token' => 'Invalid or expired reset token.']);
        }

        DB::table('app_user')->where('id', $record->user_id)->update([
            'password_hash' => Hash::make($data['password']),
            'updated_at' => now(),
        ]);

        DB::table('user_session')
            ->where('user_id', $record->user_id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        DB::table('personal_access_tokens')
            ->where('tokenable_id', $record->user_id)
            ->where('tokenable_type', AppUser::class)
            ->delete();

        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $request->attributes->get('tenant_id'),
            'scope' => 'tenant',
            'user_id' => $record->user_id,
            'entity_type' => 'app_user',
            'entity_id' => $record->user_id,
            'action' => 'password_reset',
            'created_at' => now(),
        ]);

        return response()->json(['message' => 'Password has been reset. Please sign in again.']);
    }
    public function changePassword(Request $request): JsonResponse
{
    $data = $request->validate([
        'current_password' => ['required', 'string'],
        'password' => ['required', 'string', 'min:10', 'confirmed', 'different:current_password'],
    ]);

    $user = $request->user();
    $dbUser = DB::table('app_user')->where('id', $user->id)->first();

    if (! $dbUser || ! Hash::check($data['current_password'], $dbUser->password_hash)) {
        throw ValidationException::withMessages(['current_password' => 'Current password is incorrect.']);
    }

    DB::table('app_user')->where('id', $user->id)->update([
        'password_hash' => Hash::make($data['password']),
        'updated_at' => now(),
    ]);

    // إلغاء كل الجلسات والتوكنات ما عدا الحالية
    DB::table('user_session')
        ->where('user_id', $user->id)
        ->whereNull('revoked_at')
        ->update(['revoked_at' => now()]);

    $currentTokenId = $user->currentAccessToken()?->id;
    DB::table('personal_access_tokens')
        ->where('tokenable_id', $user->id)
        ->where('tokenable_type', AppUser::class)
        ->when($currentTokenId, fn ($q) => $q->where('id', '!=', $currentTokenId))
        ->delete();

    DB::table('audit_log')->insert([
        'id' => (string) Str::uuid(),
        'tenant_id' => $request->attributes->get('tenant_id'),
        'scope' => 'tenant',
        'user_id' => $user->id,
        'entity_type' => 'app_user',
        'entity_id' => $user->id,
        'action' => 'password_change',
        'created_at' => now(),
    ]);

    return response()->json(['message' => 'Password changed.']);
}
}
