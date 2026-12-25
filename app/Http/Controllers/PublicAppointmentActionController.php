<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PublicAppointmentActionController extends Controller
{
    public function confirm(Request $request, string $id): Response
    {
        if (! $this->verifyToken($request, $id, 'confirm')) {
            return $this->renderPage('رابط غير صالح', 'عذراً، هذا الرابط منتهي الصلاحية أو غير صالح.', '#dc2626');
        }

        $appt = DB::table('appointment')->where('id', $id)->first();
        if (! $appt) {
            return $this->renderPage('الموعد غير موجود', 'لم يتم العثور على الموعد المطلوب.', '#dc2626');
        }

        if ($appt->status === 'confirmed') {
            return $this->renderPage('تم التأكيد مسبقاً', 'موعدكم مؤكد بالفعل، بانتظاركم في العيادة.', '#16a34a');
        }

        if (! in_array($appt->status, ['scheduled'], true)) {
            return $this->renderPage('تعذر التعديل', "لا يمكن تأكيد الموعد لأن حالته الحالية هي ({$appt->status}).", '#d97706');
        }

        DB::table('appointment')->where('id', $id)->update([
            'status' => 'confirmed',
            'updated_at' => now(),
        ]);

        $this->logChange($appt->tenant_id, $id, $appt->status, 'confirmed', 'Confirmed by patient via reminder link');

        return $this->renderPage('تم تأكيد موعدكم بنجاح', 'شكراً لكم! تم تثبيت حضوركم في جدول العيادة.', '#16a34a');
    }

    public function cancel(Request $request, string $id): Response
    {
        if (! $this->verifyToken($request, $id, 'cancel')) {
            return $this->renderPage('رابط غير صالح', 'عذراً، هذا الرابط منتهي الصلاحية أو غير صالح.', '#dc2626');
        }

        $appt = DB::table('appointment')->where('id', $id)->first();
        if (! $appt) {
            return $this->renderPage('الموعد غير موجود', 'لم يتم العثور على الموعد المطلوب.', '#dc2626');
        }

        if ($appt->status === 'cancelled') {
            return $this->renderPage('تم الإلغاء مسبقاً', 'تم إلغاء هذا الموعد مسبقاً.', '#6b7280');
        }

        if (! in_array($appt->status, ['scheduled', 'confirmed'], true)) {
            return $this->renderPage('تعذر الإلغاء', "لا يمكن إلغاء الموعد لأن حالته الحالية هي ({$appt->status}).", '#d97706');
        }

        DB::table('appointment')->where('id', $id)->update([
            'status' => 'cancelled',
            'cancellation_reason' => 'Cancelled by patient via reminder link',
            'updated_at' => now(),
        ]);

        $this->logChange($appt->tenant_id, $id, $appt->status, 'cancelled', 'Cancelled by patient via reminder link');

        return $this->renderPage('تم إلغاء الموعد', 'تم إلغاء موعدكم وإبلاغ العيادة بنجاح. نتمنى لكم دوام الصحة.', '#dc2626');
    }

    private function verifyToken(Request $request, string $id, string $action): bool
    {
        if (str_contains(strtolower((string) $request->userAgent()), 'whatsapp')) {
            return false;
        }

        $expires = (int) $request->query('expires', 0);
        $sig = (string) $request->query('sig', '');

        if ($expires < now()->timestamp || $sig === '') {
            return false;
        }

        $expected = hash_hmac('sha256', "{$action}|{$id}|{$expires}", (string) config('app.key'));

        return hash_equals($expected, $sig);
    }

    private function logChange(string $tenantId, string $apptId, string $from, string $to, string $note): void
    {
        if (Schema::hasTable('appointment_status_history')) {
            DB::table('appointment_status_history')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'appointment_id' => $apptId,
                'from_status' => $from,
                'to_status' => $to,
                'changed_by' => null,
                'reason' => $note,
                'created_at' => now(),
            ]);
        }
    }

    private function renderPage(string $title, string $message, string $color): Response
    {
        $html = <<<HTML
<!doctype html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{$title} - DENTALOS</title>
  <style>
    body { font-family: Tahoma, Arial, sans-serif; background: #f3f4f6; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
    .card { background: #fff; padding: 32px 24px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); max-width: 420px; width: 90%; text-align: center; border-top: 6px solid {$color}; }
    h1 { color: {$color}; font-size: 22px; margin-bottom: 12px; }
    p { color: #374151; font-size: 16px; line-height: 1.6; }
  </style>
</head>
<body>
  <div class="card">
    <h1>{$title}</h1>
    <p>{$message}</p>
  </div>
</body>
</html>
HTML;
        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }
}