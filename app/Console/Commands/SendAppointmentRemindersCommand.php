<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendAppointmentRemindersCommand extends Command
{
    protected $signature = 'appointments:send-reminders';
    protected $description = 'Send automated in-app, email, and WhatsApp (WAHA) reminders with one-time action page link';

    public function handle(): int
    {
        $now = now();
        $windowEnd = $now->copy()->addHours(24);

        $appointments = DB::table('appointment')
            ->join('patient', 'patient.id', '=', 'appointment.patient_id')
            ->join('clinic_branch', 'clinic_branch.id', '=', 'appointment.branch_id')
            ->join('tenant', 'tenant.id', '=', 'appointment.tenant_id')
            ->leftJoin('provider', 'provider.id', '=', 'appointment.provider_id')
            ->leftJoin('app_user as doc_user', 'doc_user.id', '=', 'provider.user_id')
            ->whereIn('appointment.status', ['scheduled', 'confirmed'])
            ->whereBetween('appointment.starts_at', [$now, $windowEnd])
            ->get([
                'appointment.id',
                'appointment.tenant_id',
                'appointment.patient_id',
                'appointment.starts_at',
                'patient.first_name as patient_first',
                'patient.last_name as patient_last',
                'patient.phone as patient_phone',
                'patient.email as patient_email',
                'clinic_branch.name as branch_name',
                'tenant.name as clinic_name',
                'tenant.phone as clinic_phone',
                'tenant.country_code',
                'doc_user.first_name as doc_first',
                'doc_user.last_name as doc_last',
            ]);

        $created = 0;
        $wahaUrl = rtrim((string) env('WAHA_URL', 'http://localhost:3000'), '/');
        $wahaKey = (string) env('WAHA_API_KEY', '');
        $baseUrl = rtrim((string) config('app.url'), '/');

        foreach ($appointments as $appt) {
            $patientName = trim($appt->patient_first . ' ' . $appt->patient_last);
            $doctorName = trim(($appt->doc_first ?? '') . ' ' . ($appt->doc_last ?? '')) ?: 'الطبيب المختص';
            $dt = Carbon::parse($appt->starts_at);
            $dateStr = $dt->format('Y-m-d');
            $timeStr = $dt->format('h:i A');

            $actionUrl = $this->getOrCreateActionUrl($appt->tenant_id, $appt->id, $baseUrl);
            $phoneLine = ! empty($appt->clinic_phone) ? "\n\u{1F4DE} *للاستفسار:* {$appt->clinic_phone}" : '';

            $text = "\u{1F9B7} *تذكير بموعدكم الطبي*\n\n"
                . "مرحباً *{$patientName}*،\n"
                . "نذكّركم بموعدكم القادم في *{$appt->clinic_name}*:\n\n"
                . "\u{1F4CD} *الفرع:* {$appt->branch_name}\n"
                . "\u{1F468}\u{200D}\u{2695}\u{FE0F} *الطبيب:* {$doctorName}\n"
                . "\u{1F4C5} *التاريخ:* {$dateStr}\n"
                . "\u{23F0} *الساعة:* {$timeStr}{$phoneLine}\n\n"
                . "\u{1F517} *لتأكيد الحضور أو إلغاء الموعد:*\n{$actionUrl}\n\n"
                . "_نتمنى لكم دوام الصحة والعافية_ \u{2728}";

            // 1. In-App Notification
            $inAppKey = "appointment_reminder:in_app:{$appt->id}";
            if (! $this->alreadySent($appt->tenant_id, $inAppKey)) {
                $this->logNotification($appt->tenant_id, $appt->patient_id, $appt->id, $inAppKey, 'in_app', $text, 'sent', null, $now);
                $created++;
            }

            // 2. Automated Email Reminder (Rich Arabic RTL HTML matching WhatsApp template)
            if (! empty($appt->patient_email)) {
                $emailKey = "appointment_reminder:email:{$appt->id}";
                if (! $this->alreadySent($appt->tenant_id, $emailKey)) {
                    try {
                        $htmlBody = $this->buildEmailHtml(
                            $patientName,
                            $appt->clinic_name,
                            $appt->branch_name,
                            $doctorName,
                            $dateStr,
                            $timeStr,
                            $appt->clinic_phone,
                            $actionUrl
                        );
                        Mail::html($htmlBody, function ($m) use ($appt) {
                            $m->to($appt->patient_email)->subject("🦷 تذكير بموعدكم الطبي في {$appt->clinic_name}");
                        });
                        usleep(700000);
                        $this->logNotification($appt->tenant_id, $appt->patient_id, $appt->id, $emailKey, 'email', $text, 'sent', null, $now);
                        $created++;
                    } catch (Throwable $e) {
                        $this->logNotification($appt->tenant_id, $appt->patient_id, $appt->id, $emailKey, 'email', $text, 'failed', substr($e->getMessage(), 0, 250), $now);
                    }
                }
            }

            // 3. Automated WhatsApp Reminder via Docker WAHA
            $chatId = $this->toWhatsAppChatId($appt->patient_phone, $appt->country_code ?: 'SY');
            if ($chatId && $wahaUrl !== '') {
                $waKey = "appointment_reminder:whatsapp:{$appt->id}";
                if (! $this->alreadySent($appt->tenant_id, $waKey)) {
                    try {
                        $resp = Http::timeout(8)
                            ->withHeaders($wahaKey !== '' ? ['X-Api-Key' => $wahaKey] : [])
                            ->post("{$wahaUrl}/api/sendText", [
                                'session' => 'default',
                                'chatId' => $chatId,
                                'text' => $text,
                            ]);

                        if ($resp->successful()) {
                            $this->logNotification($appt->tenant_id, $appt->patient_id, $appt->id, $waKey, 'whatsapp', $text, 'sent', null, $now);
                            $created++;
                        } else {
                            $this->logNotification($appt->tenant_id, $appt->patient_id, $appt->id, $waKey, 'whatsapp', $text, 'failed', 'HTTP ' . $resp->status(), $now);
                        }
                    } catch (Throwable $e) {
                        $this->logNotification($appt->tenant_id, $appt->patient_id, $appt->id, $waKey, 'whatsapp', $text, 'failed', substr($e->getMessage(), 0, 250), $now);
                    }
                }
            }
        }

        $this->info("Created {$created} reminder notification(s).");
        return self::SUCCESS;
    }

    private function buildEmailHtml(
        string $patientName,
        string $clinicName,
        string $branchName,
        string $doctorName,
        string $dateStr,
        string $timeStr,
        ?string $clinicPhone,
        string $actionUrl
    ): string {
        $pName = e($patientName);
        $cName = e($clinicName);
        $bName = e($branchName);
        $dName = e($doctorName);
        $url   = e($actionUrl);
        $phoneRow = ! empty($clinicPhone)
            ? '<tr><td style="padding:8px 0;color:#64748b;">📞 للاستفسار:</td><td style="padding:8px 0;font-weight:bold;color:#0f172a;" dir="ltr">' . e($clinicPhone) . '</td></tr>'
            : '';

        return <<<HTML
<!doctype html>
<html lang="ar" dir="rtl">
<head><meta charset="utf-8"></head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Tahoma,Arial,sans-serif;direction:rtl;">
  <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 8px 24px rgba(15,23,42,0.08);border-top:6px solid #0284c7;">
    <div style="padding:24px 24px 12px;text-align:center;">
      <div style="font-size:28px;margin-bottom:6px;">🦷</div>
      <h2 style="margin:0;color:#0f172a;font-size:20px;">تذكير بموعدكم الطبي</h2>
      <p style="margin:8px 0 0;color:#475569;font-size:15px;">مرحباً <strong>{$pName}</strong>، نذكّركم بموعدكم القادم في <strong>{$cName}</strong></p>
    </div>
    <div style="padding:12px 24px;">
      <table style="width:100%;border-collapse:collapse;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px 16px;font-size:15px;">
        <tr><td style="padding:8px 0;color:#64748b;width:35%;">📍 الفرع:</td><td style="padding:8px 0;font-weight:bold;color:#0f172a;">{$bName}</td></tr>
        <tr><td style="padding:8px 0;color:#64748b;">👨‍⚕️ الطبيب:</td><td style="padding:8px 0;font-weight:bold;color:#0f172a;">{$dName}</td></tr>
        <tr><td style="padding:8px 0;color:#64748b;">📅 التاريخ:</td><td style="padding:8px 0;font-weight:bold;color:#0f172a;">{$dateStr}</td></tr>
        <tr><td style="padding:8px 0;color:#64748b;">⏰ الساعة:</td><td style="padding:8px 0;font-weight:bold;color:#0f172a;">{$timeStr}</td></tr>
        {$phoneRow}
      </table>
    </div>
    <div style="padding:16px 24px 24px;text-align:center;">
      <a href="{$url}" style="display:inline-block;background:#16a34a;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:10px;font-size:16px;font-weight:bold;">
        ✅ تأكيد الحضور أو إلغاء الموعد
      </a>
      <p style="margin:18px 0 0;color:#64748b;font-size:13px;font-style:italic;">نتمنى لكم دوام الصحة والعافية ✨</p>
    </div>
  </div>
</body>
</html>
HTML;
    }

    private function getOrCreateActionUrl(string $tenantId, string $appointmentId, string $baseUrl): string
    {
        $rawToken = Str::random(40);
        DB::table('appointment_action_tokens')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'appointment_id' => $appointmentId,
            'token_hash' => hash('sha256', $rawToken),
            'expires_at' => now()->addHours(24),
            'used_at' => null,
            'chosen_action' => null,
            'created_at' => now(),
        ]);

        return "{$baseUrl}/appointments/action/{$rawToken}";
    }

    private function alreadySent(string $tenantId, string $dedupeKey): bool
    {
        return DB::table('notification')
            ->where('tenant_id', $tenantId)
            ->where('dedupe_key', $dedupeKey)
            ->where('status', 'sent')
            ->exists();
    }

    private function logNotification(string $tenantId, string $patientId, string $apptId, string $dedupeKey, string $channel, string $body, string $status, ?string $error, $now): void
    {
        DB::table('notification')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'recipient_user_id' => null,
            'patient_id' => $patientId,
            'appointment_id' => $apptId,
            'dedupe_key' => $dedupeKey,
            'channel' => $channel,
            'notification_type' => 'appointment_reminder',
            'subject' => 'Upcoming Appointment Reminder',
            'body' => $body,
            'status' => $status,
            'scheduled_at' => $now,
            'sent_at' => $status === 'sent' ? $now : null,
            'read_at' => null,
            'error_message' => $error,
            'created_at' => $now,
            'recipient_key' => $patientId,
            'retry_count' => 0,
        ]);
    }

    private function toWhatsAppChatId(?string $rawPhone, string $countryCode): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $rawPhone);
        if ($digits === '' || strlen($digits) < 7) {
            return null;
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (strtoupper($countryCode) === 'SY') {
            if (str_starts_with($digits, '09') && strlen($digits) === 10) {
                $digits = '963' . substr($digits, 1);
            } elseif (str_starts_with($digits, '9') && strlen($digits) === 9) {
                $digits = '963' . $digits;
            }
            if (! preg_match('/^9639\d{8}$/', $digits)) {
                return null;
            }
        } elseif (str_starts_with($digits, '0')) {
            $digits = ltrim($digits, '0');
        }

        return $digits . '@c.us';
    }
}