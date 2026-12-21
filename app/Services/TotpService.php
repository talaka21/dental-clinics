<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TotpService
{
    private const ISSUER = 'DentalOS';
    private const RECOVERY_COUNT = 8;

    private Google2FA $g;

    public function __construct()
    {
        $this->g = new Google2FA();
    }

    // 1) إعداد: يولّد سراً جديداً (غير مفعّل بعد)
    public function beginSetup(string $userId, string $email): array
    {
        $secret = $this->g->generateSecretKey();

        DB::table('app_user')->where('id', $userId)->update([
            'otp_secret' => encrypt($secret),
            'otp_last_counter' => null,
            'otp_enabled' => false,
        ]);

        return [
            'secret' => $secret,
            'otpauth_url' => $this->g->getQRCodeUrl(self::ISSUER, $email, $secret),
        ];
    }

    // 2) تأكيد أول كود ثم التفعيل، ويرجع الرموز الاحتياطية مرة واحدة فقط
    public function confirmSetup(string $userId, string $code): array
    {
        $user = DB::table('app_user')->where('id', $userId)->first();
        if (! $user || ! $user->otp_secret) {
            throw ValidationException::withMessages(['otp' => 'Setup not started.']);
        }

        $secret = decrypt($user->otp_secret);
        $counter = $this->g->verifyKeyNewer($secret, $code, null);

        if ($counter === false) {
            throw ValidationException::withMessages(['code' => 'Invalid code.']);
        }

        $plain = [];
        $hashes = [];
        for ($i = 0; $i < self::RECOVERY_COUNT; $i++) {
            $c = Str::lower(Str::random(4) . '-' . Str::random(4));
            $plain[] = $c;
            $hashes[] = Hash::make($c);
        }

        DB::table('app_user')->where('id', $userId)->update([
            'otp_enabled' => true,
            'otp_last_counter' => $counter,
            'otp_recovery_codes' => json_encode($hashes),
        ]);

        return $plain;
    }

    // 3) التحقق عند تسجيل الدخول: كود TOTP أو رمز احتياطي
    public function verifyLogin(string $userId, string $code): void
    {
        $user = DB::table('app_user')->where('id', $userId)->first();
        if (! $user || ! $user->otp_enabled || ! $user->otp_secret) {
            throw ValidationException::withMessages(['otp' => 'OTP not enabled.']);
        }

        // رمز احتياطي (مثل xxxx-xxxx)
        if (str_contains($code, '-')) {
            $this->consumeRecoveryCode($user, Str::lower($code));
            return;
        }

        // منع إعادة استخدام نفس الكود في نفس الفترة (replay protection)
        $counter = $this->g->verifyKeyNewer(
            decrypt($user->otp_secret),
            $code,
            $user->otp_last_counter
        );

        if ($counter === false) {
            throw ValidationException::withMessages(['otp' => 'Invalid OTP.']);
        }

        DB::table('app_user')->where('id', $userId)->update(['otp_last_counter' => $counter]);
    }

    private function consumeRecoveryCode(object $user, string $code): void
    {
        $hashes = json_decode($user->otp_recovery_codes ?? '[]', true) ?: [];

        foreach ($hashes as $i => $hash) {
            if (Hash::check($code, $hash)) {
                unset($hashes[$i]);
                DB::table('app_user')->where('id', $user->id)
                    ->update(['otp_recovery_codes' => json_encode(array_values($hashes))]);
                return;
            }
        }

        throw ValidationException::withMessages(['otp' => 'Invalid OTP.']);
    }
}
