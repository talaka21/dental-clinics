<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
class PublicAppointmentActionController extends Controller
{
    public function show(string $token): Response
    {
        $record = $this->findTokenRecord($token);
        if (! $record) {
            return $this->renderResult('رابط غير صالح', 'عذراً، هذا الرابط غير صحيح أو غير موجود.', '#dc2626');
        }

        if ($record->used_at !== null) {
            $prev = $record->chosen_action === 'confirm' ? 'تم تأكيد الحضور مسبقاً' : 'تم إلغاء الموعد مسبقاً';
            return $this->renderResult($prev, 'تم تنفيذ هذا الإجراء مسبقاً ولا يمكن استخدام الرابط مرة أخرى.', '#6b7280', $record->clinic_phone);
        }

        if (Carbon::parse($record->expires_at)->isPast()) {
            return $this->renderResult('انتهت صلاحية الرابط', 'عذراً، انتهت صلاحية هذا الرابط (24 ساعة). يرجى التواصل مع العيادة مباشرة.', '#d97706', $record->clinic_phone);
        }

        if (! in_array($record->appointment_status, ['scheduled', 'confirmed'], true)) {
            return $this->renderResult('الموعد غير متاح للتعديل', 'لا يمكن تعديل هذا الموعد في حالته الحالية. يرجى التواصل مع العيادة.', '#d97706', $record->clinic_phone);
        }

        $dt = Carbon::parse($record->starts_at);
        $dateStr = $dt->format('Y-m-d');
        $timeStr = $dt->format('h:i A');
        $csrf = csrf_token();
        $actionUrl = url('/appointments/action/' . urlencode($token));
        $patientName = e(trim($record->patient_first . ' ' . $record->patient_last));
        $clinicName = e($record->clinic_name);
        $branchName = e($record->branch_name);
        $clinicPhone = e($record->clinic_phone ?: '');

        $confirmButton = $record->appointment_status === 'scheduled'
            ? '<button type="submit" name="action" value="confirm" class="btn btn-confirm">تأكيد الحضور</button>'
            : '<div class="badge-confirmed">موعدكم مؤكد حالياً</div>';

        $phoneHtml = $clinicPhone !== '' ? "<p class=\"phone\">للاستفسار أو إعادة الجدولة: <strong dir=\"ltr\">{$clinicPhone}</strong></p>" : '';

        $html = <<<HTML
<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>إدارة الموعد - {$clinicName}</title>
  <style>
    body { font-family: Tahoma, Arial, sans-serif; background: #f3f4f6; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 16px; }
    .card { background: #fff; padding: 28px 22px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); max-width: 440px; width: 100%; border-top: 6px solid #0284c7; }
    h1 { color: #0f172a; font-size: 20px; margin: 0 0 8px; text-align: center; }
    .sub { color: #475569; font-size: 14px; text-align: center; margin-bottom: 20px; }
    .details { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; margin-bottom: 20px; font-size: 15px; line-height: 1.8; color: #1e293b; }
    .btn { display: block; width: 100%; padding: 13px; border: none; border-radius: 10px; font-size: 16px; font-weight: bold; cursor: pointer; margin-bottom: 10px; }
    .btn-confirm { background: #16a34a; color: #fff; }
    .btn-cancel { background: #fee2e2; color: #b91c1c; }
    .badge-confirmed { background: #dcfce7; color: #166534; padding: 10px; border-radius: 10px; text-align: center; font-weight: bold; margin-bottom: 12px; }
    input[type="text"] { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 10px; font-size: 14px; }
    .phone { text-align: center; color: #64748b; font-size: 13px; margin-top: 14px; }
  </style>
</head>
<body>
  <div class="card">
    <h1>{$clinicName}</h1>
    <p class="sub">مرحباً <strong>{$patientName}</strong>، يرجى تأكيد أو إلغاء موعدكم</p>
    <div class="details">
      <div><strong>الفرع:</strong> {$branchName}</div>
      <div><strong>التاريخ:</strong> {$dateStr}</div>
      <div><strong>الساعة:</strong> {$timeStr}</div>
    </div>
    <form method="POST" action="{$actionUrl}">
      <input type="hidden" name="_token" value="{$csrf}">
      {$confirmButton}
      <input type="text" name="note" maxlength="200" placeholder="سبب الإلغاء أو ملاحظة للعيادة (اختياري)">
      <button type="submit" name="action" value="cancel" class="btn btn-cancel">إلغاء الموعد</button>
    </form>
    {$phoneHtml}
  </div>
</body>
</html>
HTML;
        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function submit(Request $request, string $token): Response
    {
        $request->validate(['note' => ['nullable', 'string', 'max:200']]);

        $action = (string) $request->input('action');
        if (! in_array($action, ['confirm', 'cancel'], true)) {
            return $this->renderResult('طلب غير صالح', 'يرجى اختيار إجراء صحيح.', '#dc2626');
        }

        $note = trim((string) $request->input('note', ''));
        $hash = hash('sha256', $token);

        return DB::transaction(function () use ($hash, $action, $note) {
            $tok = DB::table('appointment_action_tokens')->where('token_hash', $hash)->lockForUpdate()->first();
            if (! $tok) {
                return $this->renderResult('رابط غير صالح', 'عذراً، هذا الرابط غير صحيح.', '#dc2626');
            }

            $clinicPhone = DB::table('tenant')->where('id', $tok->tenant_id)->value('phone');

            if ($tok->used_at !== null) {
                return $this->renderResult('تم التنفيذ مسبقاً', 'تم استخدام هذا الرابط مسبقاً ولا يمكن تكرار العملية.', '#6b7280', $clinicPhone);
            }

            if (Carbon::parse($tok->expires_at)->isPast()) {
                return $this->renderResult('انتهت صلاحية الرابط', 'عذراً، انتهت صلاحية هذا الرابط. يرجى التواصل مع العيادة.', '#d97706', $clinicPhone);
            }

            // استهلاك التوكن بتحديث شرطي: إذا لم يتأثر صف واحد، فهناك طلب آخر سبقنا
            $marked = DB::table('appointment_action_tokens')
                ->where('id', $tok->id)
                ->whereNull('used_at')
                ->update(['used_at' => now(), 'chosen_action' => $action]);

            if ($marked !== 1) {
                return $this->renderResult('تم التنفيذ مسبقاً', 'تم استخدام هذا الرابط مسبقاً.', '#6b7280', $clinicPhone);
            }

            $appt = DB::table('appointment')->where('id', $tok->appointment_id)->lockForUpdate()->first();
            if (! $appt) {
                return $this->renderResult('الموعد غير موجود', 'لم يتم العثور على الموعد المطلوب.', '#dc2626', $clinicPhone);
            }

            if ($action === 'confirm') {
                if ($appt->status !== 'scheduled') {
                    return $this->renderResult('تعذر التأكيد', "لا يمكن تأكيد الموعد لأن حالته الحالية هي ({$appt->status}).", '#d97706', $clinicPhone);
                }

                DB::table('appointment')->where('id', $appt->id)->update([
                    'status' => 'confirmed',
                    'updated_at' => now(),
                ]);
                $this->logHistory($appt->tenant_id, $appt->id, $appt->status, 'confirmed', 'Confirmed by patient via reminder page');
                $this->notifyClinicStaff($appt->tenant_id, $appt->patient_id, $appt->id, 'patient_confirmed', 'قام المريض بتأكيد حضوره للموعد عبر رابط التذكير.');
            } else {
                if (! in_array($appt->status, ['scheduled', 'confirmed'], true)) {
                    return $this->renderResult('تعذر الإلغاء', "لا يمكن إلغاء الموعد لأن حالته الحالية هي ({$appt->status}).", '#d97706', $clinicPhone);
                }

                $reason = $note !== '' ? "Cancelled by patient: {$note}" : 'Cancelled by patient via reminder page';
                DB::table('appointment')->where('id', $appt->id)->update([
                    'status' => 'cancelled',
                    'cancellation_reason' => substr($reason, 0, 250),
                    'updated_at' => now(),
                ]);
                $this->logHistory($appt->tenant_id, $appt->id, $appt->status, 'cancelled', $reason);
                $this->notifyClinicStaff($appt->tenant_id, $appt->patient_id, $appt->id, 'patient_cancelled', "قام المريض بإلغاء موعده عبر رابط التذكير. {$note}");
            }

            if ($action === 'confirm') {
                return $this->renderResult('تم تأكيد موعدكم بنجاح', 'شكراً لكم! تم تثبيت حضوركم في جدول العيادة، بانتظاركم في الموعد المحدد.', '#16a34a', $clinicPhone);
            }

            return $this->renderResult('تم إلغاء الموعد', 'تم إلغاء موعدكم وإبلاغ العيادة فوراً. لحجز موعد بديل يرجى التواصل مع العيادة.', '#dc2626', $clinicPhone);
        });
    }

    private function findTokenRecord(string $token): ?object
    {
        $hash = hash('sha256', $token);

        return DB::table('appointment_action_tokens as t')
            ->join('appointment as a', 'a.id', '=', 't.appointment_id')
            ->join('patient as p', 'p.id', '=', 'a.patient_id')
            ->join('clinic_branch as b', 'b.id', '=', 'a.branch_id')
            ->join('tenant as tn', 'tn.id', '=', 'a.tenant_id')
            ->where('t.token_hash', $hash)
            ->first([
                't.expires_at',
                't.used_at',
                't.chosen_action',
                'a.status as appointment_status',
                'a.starts_at',
                'p.first_name as patient_first',
                'p.last_name as patient_last',
                'b.name as branch_name',
                'tn.name as clinic_name',
                'tn.phone as clinic_phone',
            ]);
    }

    private function logHistory(string $tenantId, string $apptId, string $from, string $to, string $note): void
    {
        if (! Schema::hasTable('appointment_status_history')) {
            return;
        }

        $row = [
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'appointment_id' => $apptId,
            'from_status' => $from,
            'to_status' => $to,
          'changed_by' => $this->systemUserId(), // التغيير من المريض، وليس من مستخدم في النظام
        ];
        if (Schema::hasColumn('appointment_status_history', 'changed_at')) {
            $row['changed_at'] = now();
        } elseif (Schema::hasColumn('appointment_status_history', 'created_at')) {
            $row['created_at'] = now();
        }
        if (Schema::hasColumn('appointment_status_history', 'notes')) {
            $row['notes'] = $note;
        } elseif (Schema::hasColumn('appointment_status_history', 'reason')) {
            $row['reason'] = $note;
        }
        DB::table('appointment_status_history')->insert($row);
    }
    private function systemUserId(): string
{
    $email = 'patient-actions@system.internal';

    $id = DB::table('app_user')->where('email', $email)->value('id');
    if ($id) {
        return $id;
    }

    $id = (string) Str::uuid();
    DB::table('app_user')->insert([
        'id' => $id,
        'email' => $email,
        'password_hash' => Hash::make(Str::random(64)), // كلمة عشوائية، لا أحد يعرفها
        'first_name' => 'Patient',
        'last_name' => 'Action',
        'is_active' => false, // لا يسجّل دخول أبداً
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $id;
}

    private function notifyClinicStaff(string $tenantId, string $patientId, string $apptId, string $type, string $body): void
    {
        // السكرتيرة ومدير العيادة فقط
        $staffIds = DB::table('tenant_user as tu')
            ->join('user_role as ur', function ($j) use ($tenantId) {
                $j->on('ur.user_id', '=', 'tu.user_id')->where('ur.tenant_id', '=', $tenantId);
            })
            ->join('role as r', 'r.id', '=', 'ur.role_id')
            ->where('tu.tenant_id', $tenantId)
            ->where('tu.status', 'active')
            ->whereIn('r.name', ['Secretary', 'Admin'])
            ->distinct()
            ->pluck('tu.user_id');

        $now = now();
        foreach ($staffIds as $userId) {
            DB::table('notification')->insertOrIgnore([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'recipient_user_id' => $userId,
                'patient_id' => $patientId,
                'appointment_id' => $apptId,
                'dedupe_key' => "{$type}:{$apptId}:{$userId}",
                'channel' => 'in_app',
                'notification_type' => $type,
                'subject' => $type === 'patient_confirmed' ? 'Patient Confirmed Appointment' : 'Patient Cancelled Appointment',
                'body' => trim($body),
                'status' => 'sent',
                'scheduled_at' => $now,
                'sent_at' => $now,
                'read_at' => null,
                'error_message' => null,
                'created_at' => $now,
                'recipient_key' => $userId,
                'retry_count' => 0,
            ]);
        }
    }

    private function renderResult(string $title, string $message, string $color, ?string $clinicPhone = null): Response
    {
        $phoneLine = ! empty($clinicPhone)
            ? '<p style="color:#64748b;font-size:14px;margin-top:16px;">للتواصل مع العيادة: <strong dir="ltr">' . e($clinicPhone) . '</strong></p>'
            : '';

        $html = <<<HTML
<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{$title} - DENTALOS</title>
  <style>
    body { font-family: Tahoma, Arial, sans-serif; background: #f3f4f6; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 16px; }
    .card { background: #fff; padding: 32px 24px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); max-width: 420px; width: 100%; text-align: center; border-top: 6px solid {$color}; }
    h1 { color: {$color}; font-size: 22px; margin-bottom: 12px; }
    p { color: #374151; font-size: 16px; line-height: 1.6; }
  </style>
</head>
<body>
  <div class="card">
    <h1>{$title}</h1>
    <p>{$message}</p>
    {$phoneLine}
  </div>
</body>
</html>
HTML;
        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
