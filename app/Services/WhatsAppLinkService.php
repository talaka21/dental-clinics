<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WhatsAppLinkService
{
    public function appointmentReminder(string $tenantId, string $appointmentId, string $actorUserId): array
    {
        $row = DB::table('appointment')
            ->join('patient', 'patient.id', '=', 'appointment.patient_id')
            ->join('clinic_branch', 'clinic_branch.id', '=', 'appointment.branch_id')
            ->join('provider', 'provider.id', '=', 'appointment.provider_id')
            ->leftJoin('app_user', 'app_user.id', '=', 'provider.user_id')
            ->join('tenant', 'tenant.id', '=', 'appointment.tenant_id')
            ->where('appointment.tenant_id', $tenantId)
            ->where('appointment.id', $appointmentId)
            ->first([
                'appointment.id',
                'appointment.starts_at',
                'appointment.status',
                'patient.first_name as patient_first',
                'patient.last_name as patient_last',
                'patient.phone as patient_phone',
                'clinic_branch.name as branch_name',
                'app_user.first_name as doc_first',
                'app_user.last_name as doc_last',
                'tenant.name as clinic_name',
                'tenant.country_code',
            ]);

        if (! $row) {
            abort(404, 'Appointment not found.');
        }

        $phone = $this->normalizePhone($row->patient_phone, $row->country_code ?: 'SY');
        $patientName = trim($row->patient_first . ' ' . $row->patient_last);
        $doctorName = trim(($row->doc_first ?? '') . ' ' . ($row->doc_last ?? '')) ?: 'الطبيب المختص';

        $message = "مرحباً {$patientName}،\n"
            . "نذكّركم بموعدكم في {$row->clinic_name} ({$row->branch_name})\n"
            . "مع: {$doctorName}\n"
            . "التاريخ والوقت: {$row->starts_at}\n"
            . "نتمنى لكم دوام الصحة والعافية.";

        $url = implode('/', ['https:/', 'wa.me', $phone]) . '?text=' . rawurlencode($message);

        $this->audit($tenantId, $actorUserId, 'appointment', $row->id, 'whatsapp_reminder_link');

        return [
            'phone' => '+' . $phone,
            'message' => $message,
            'whatsapp_url' => $url,
        ];
    }

    public function invoiceSummary(string $tenantId, string $invoiceId, string $actorUserId): array
    {
        $row = DB::table('patient_invoice')
            ->join('patient', 'patient.id', '=', 'patient_invoice.patient_id')
            ->join('tenant', 'tenant.id', '=', 'patient_invoice.tenant_id')
            ->where('patient_invoice.tenant_id', $tenantId)
            ->where('patient_invoice.id', $invoiceId)
            ->first([
                'patient_invoice.id',
                'patient_invoice.invoice_number',
                'patient_invoice.total_amount',
                'patient_invoice.amount_paid',
                'patient_invoice.currency_code',
                'patient_invoice.status',
                'patient.first_name as patient_first',
                'patient.last_name as patient_last',
                'patient.phone as patient_phone',
                'tenant.name as clinic_name',
                'tenant.country_code',
            ]);

        if (! $row) {
            abort(404, 'Invoice not found.');
        }

        $phone = $this->normalizePhone($row->patient_phone, $row->country_code ?: 'SY');
        $patientName = trim($row->patient_first . ' ' . $row->patient_last);
        $balance = round((float) $row->total_amount - (float) $row->amount_paid, 2);
        $currency = $row->currency_code ?: 'SYP';

        $message = "مرحباً {$patientName}،\n"
            . "تفاصيل فاتورتكم رقم ({$row->invoice_number}) لدى {$row->clinic_name}:\n"
            . "الإجمالي: {$row->total_amount} {$currency}\n"
            . "المدفوع: {$row->amount_paid} {$currency}\n"
            . "المتبقي: {$balance} {$currency}\n"
            . "شكراً لثقتكم بنا.";

        $url = implode('/', ['https:/', 'wa.me', $phone]) . '?text=' . rawurlencode($message);

        $this->audit($tenantId, $actorUserId, 'patient_invoice', $row->id, 'whatsapp_invoice_link');

        return [
            'phone' => '+' . $phone,
            'message' => $message,
            'whatsapp_url' => $url,
        ];
    }

    private function normalizePhone(?string $rawPhone, string $countryCode): string
    {
        $digits = preg_replace('/\D+/', '', (string) $rawPhone);
        if ($digits === '' || strlen($digits) < 7) {
            throw ValidationException::withMessages([
                'phone' => 'Patient does not have a valid phone number for WhatsApp.',
            ]);
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        // تحويل الأرقام السورية المحلية مثل 0933123456 إلى 963933123456
        if (strtoupper($countryCode) === 'SY') {
            if (str_starts_with($digits, '09') && strlen($digits) === 10) {
                $digits = '963' . substr($digits, 1);
            } elseif (str_starts_with($digits, '9') && strlen($digits) === 9) {
                $digits = '963' . $digits;
            }
        } elseif (str_starts_with($digits, '0')) {
            $digits = ltrim($digits, '0');
        }

        return $digits;
    }

    private function audit(string $tenantId, string $userId, string $entityType, string $entityId, string $action): void
    {
        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'tenant',
            'user_id' => $userId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'created_at' => now(),
        ]);
    }
}