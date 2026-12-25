<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlatformUserService
{
    public function resetTotp(string $tenantId, string $userId, string $reason, string $actorId): void
    {
        if (mb_strlen(trim($reason)) < 10) {
            throw ValidationException::withMessages(['reason' => 'Reason must be at least 10 characters.']);
        }

        $isMember = DB::table('tenant_user')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->exists();

        if (! $isMember) {
            throw ValidationException::withMessages(['user_id' => 'User is not a member of this clinic.']);
        }

        DB::transaction(function () use ($tenantId, $userId, $reason, $actorId) {
            $wasEnabled = (bool) DB::table('app_user')->where('id', $userId)->value('otp_enabled');

            DB::table('app_user')->where('id', $userId)->update([
                'otp_enabled' => false,
                'otp_secret' => null,
                'otp_recovery_codes' => null,
                'otp_last_counter' => null,
                'updated_at' => now(),
            ]);

            // إنهاء الجلسات والتوكنات، ليُعاد الدخول والإعداد
            DB::table('user_session')
                ->where('user_id', $userId)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            DB::table('personal_access_tokens')
                ->where('tokenable_id', $userId)
                ->where('tokenable_type', \App\Models\AppUser::class)
                ->delete();

            DB::table('audit_log')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'scope' => 'platform',
                'user_id' => $actorId,
                'entity_type' => 'app_user',
                'entity_id' => $userId,
                'action' => 'otp_reset_by_platform',
                'old_values' => json_encode(['otp_enabled' => $wasEnabled]),
                'new_values' => json_encode(['otp_enabled' => false, 'reason' => $reason]),
                'created_at' => now(),
            ]);
        });
    }
}
