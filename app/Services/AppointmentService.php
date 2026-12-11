<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    /**
     * التحقق من توفر الطبيب في الوقت المطلوب (UC21)
     */
    public function checkAvailability(string $tenantId, string $branchId, string $providerId, string $startsAt, string $endsAt, ?string $ignoreAppointmentId = null): array
    {
        $start = Carbon::parse($startsAt);
        $end = Carbon::parse($endsAt);

        if ($end->lte($start)) {
            return ['available' => false, 'reason' => 'End time must be after start time.'];
        }

        if (! $start->isSameDay($end)) {
            return ['available' => false, 'reason' => 'Appointment must start and end on the same day.'];
        }

        $weekday = $start->dayOfWeek; // 0 = Sunday .. 6 = Saturday
        $dateStr = $start->toDateString();
        $startTimeStr = $start->format('H:i:s');
        $endTimeStr = $end->format('H:i:s');

        // 1. فحص جدول دوام الطبيب في هذا الفرع واليوم
        $hasSchedule = DB::table('provider_schedule')
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('provider_id', $providerId)
            ->where('weekday', $weekday)
            ->where('is_active', true)
            ->where('valid_from', '<=', $dateStr)
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $dateStr))
            ->where('start_time', '<=', $startTimeStr)
            ->where('end_time', '>=', $endTimeStr)
            ->exists();

        if (! $hasSchedule) {
            return ['available' => false, 'reason' => 'Provider is not scheduled to work at this branch/time.'];
        }

        // 2. فحص تعارض المواعيد القائمة للطبيب (مع قفل السجلات عند الحجز)
        $conflictQuery = DB::table('appointment')
            ->where('tenant_id', $tenantId)
            ->where('provider_id', $providerId)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('starts_at', '<', $end->toDateTimeString())
            ->where('ends_at', '>', $start->toDateTimeString());

        if ($ignoreAppointmentId) {
            $conflictQuery->where('id', '!=', $ignoreAppointmentId);
        }

        if ($conflictQuery->lockForUpdate()->exists()) {
            return ['available' => false, 'reason' => 'Provider already has another appointment during this time slot.'];
        }

        return ['available' => true, 'reason' => null];
    }

    public function create(string $tenantId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId) {
            // التحقق من الفرع والطبيب والمريض
            $branchExists = DB::table('clinic_branch')
                ->where('id', $data['branch_id'])
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->exists();
            if (! $branchExists) {
                throw ValidationException::withMessages(['branch_id' => 'Branch is inactive or not found.']);
            }

            $providerExists = DB::table('provider')
                ->where('id', $data['provider_id'])
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->exists();
            if (! $providerExists) {
                throw ValidationException::withMessages(['provider_id' => 'Provider is inactive or not found.']);
            }

            $patient = DB::table('patient')
                ->where('id', $data['patient_id'])
                ->where('tenant_id', $tenantId)
                ->first();
            if (! $patient || $patient->status === 'archived') {
                throw ValidationException::withMessages(['patient_id' => 'Patient is archived or not found.']);
            }

            // فحص التوفر مع القفل (UC21 + lockForUpdate)
            $availability = $this->checkAvailability(
                $tenantId,
                $data['branch_id'],
                $data['provider_id'],
                $data['starts_at'],
                $data['ends_at']
            );

            if (! $availability['available']) {
                throw ValidationException::withMessages(['starts_at' => $availability['reason']]);
            }

            $id = (string) Str::uuid();
            $now = now();

            DB::table('appointment')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'branch_id' => $data['branch_id'],
                'patient_id' => $data['patient_id'],
                'provider_id' => $data['provider_id'],
                'appointment_type' => $data['appointment_type'],
                'starts_at' => Carbon::parse($data['starts_at'])->toDateTimeString(),
                'ends_at' => Carbon::parse($data['ends_at'])->toDateTimeString(),
                'status' => 'scheduled',
                'cancellation_reason' => null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actorUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->recordStatusHistory($tenantId, $id, null, 'scheduled', $actorUserId);
            $this->audit($tenantId, $actorUserId, 'create', $id, [
                'patient_id' => $data['patient_id'],
                'provider_id' => $data['provider_id'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'status' => 'scheduled',
            ]);

            return $id;
        });
    }

    public function transitionStatus(
        string $tenantId,
        string $appointmentId,
        string $newStatus,
        string $actorUserId,
        ?string $cancellationReason = null,
        bool $canOverride = false
    ): void {
        DB::transaction(function () use ($tenantId, $appointmentId, $newStatus, $actorUserId, $cancellationReason, $canOverride) {
            $appointment = DB::table('appointment')
                ->where('id', $appointmentId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $appointment) {
                throw ValidationException::withMessages(['appointment' => 'Appointment not found.']);
            }

            $current = $appointment->status;

            if ($current === $newStatus) {
                throw ValidationException::withMessages(['status' => "Appointment is already {$newStatus}."]);
            }

            // مصفوفة الانتقالات المسموحة افتراضياً
            $allowedTransitions = [
                'scheduled'   => ['confirmed', 'checked_in', 'cancelled', 'no_show'],
                'confirmed'   => ['checked_in', 'cancelled', 'no_show'],
                'checked_in'  => ['in_progress', 'cancelled', 'no_show'],
                'in_progress' => ['completed', 'cancelled'],
                'completed'   => [],
                'cancelled'   => [],
                'no_show'     => [],
            ];

            $isAllowed = in_array($newStatus, $allowedTransitions[$current] ?? [], true);

            if (! $isAllowed && ! $canOverride) {
                throw ValidationException::withMessages([
                    'status' => "Cannot transition appointment from '{$current}' to '{$newStatus}'.",
                ]);
            }

            if ($newStatus === 'cancelled' && empty($cancellationReason)) {
                throw ValidationException::withMessages([
                    'cancellation_reason' => 'Cancellation reason is required when cancelling an appointment.',
                ]);
            }

            DB::table('appointment')->where('id', $appointmentId)->update([
                'status' => $newStatus,
                'cancellation_reason' => $newStatus === 'cancelled' ? $cancellationReason : $appointment->cancellation_reason,
                'updated_at' => now(),
            ]);

            $this->recordStatusHistory($tenantId, $appointmentId, $current, $newStatus, $actorUserId);
                        if ($newStatus === 'confirmed') {
                $this->createSystemNotification(
                    $tenantId,
                    null,
                    $appointment->patient_id,
                    $appointmentId,
                    'appointment_confirmed',
                    'Appointment Confirmed',
                    'Your dental appointment has been confirmed.'
                );
            } elseif ($newStatus === 'checked_in') {
                $providerUserId = DB::table('provider')->where('id', $appointment->provider_id)->value('user_id');
                if ($providerUserId) {
                    $this->createSystemNotification(
                        $tenantId,
                        $providerUserId,
                        $appointment->patient_id,
                        $appointmentId,
                        'patient_checked_in',
                        'Patient Arrived',
                        'Your patient has checked in at the front desk.'
                    );
                }
            }

            $this->audit($tenantId, $actorUserId, 'status_change', $appointmentId, [
                'from_status' => $current,
                'to_status' => $newStatus,
                'cancellation_reason' => $cancellationReason,
            ]);
        });
    }

    private function recordStatusHistory(string $tenantId, string $appointmentId, ?string $fromStatus, string $toStatus, string $changedBy): void
    {
        DB::table('appointment_status_history')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'appointment_id' => $appointmentId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'changed_by' => $changedBy,
            'changed_at' => now(),
        ]);
    }

    private function audit(string $tenantId, ?string $userId, string $action, string $entityId, array $new): void
    {
        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'tenant',
            'user_id' => $userId,
            'entity_type' => 'appointment',
            'entity_id' => $entityId,
            'action' => $action,
            'new_values' => json_encode($new),
            'created_at' => now(),
        ]);
    }
        public function reschedule(
        string $tenantId,
        string $appointmentId,
        string $newStartsAt,
        string $newEndsAt,
        string $actorUserId
    ): void {
        DB::transaction(function () use ($tenantId, $appointmentId, $newStartsAt, $newEndsAt, $actorUserId) {
            $appointment = DB::table('appointment')
                ->where('id', $appointmentId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $appointment) {
                throw ValidationException::withMessages(['appointment' => 'Appointment not found.']);
            }

            if (! in_array($appointment->status, ['scheduled', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot reschedule appointment in '{$appointment->status}' status.",
                ]);
            }

            // فحص التوفر للوقت الجديد مع استثناء الموعد الحالي نفسه
            $availability = $this->checkAvailability(
                $tenantId,
                $appointment->branch_id,
                $appointment->provider_id,
                $newStartsAt,
                $newEndsAt,
                $appointmentId
            );

            if (! $availability['available']) {
                throw ValidationException::withMessages(['starts_at' => $availability['reason']]);
            }

            $oldStatus = $appointment->status;
            $oldValues = [
                'starts_at' => $appointment->starts_at,
                'ends_at' => $appointment->ends_at,
                'status' => $oldStatus,
            ];

            $newValues = [
                'starts_at' => Carbon::parse($newStartsAt)->toDateTimeString(),
                'ends_at' => Carbon::parse($newEndsAt)->toDateTimeString(),
                'status' => 'scheduled',
            ];

            DB::table('appointment')->where('id', $appointmentId)->update([
                'starts_at' => $newValues['starts_at'],
                'ends_at' => $newValues['ends_at'],
                'status' => 'scheduled',
                'updated_at' => now(),
            ]);

            if ($oldStatus !== 'scheduled') {
                $this->recordStatusHistory($tenantId, $appointmentId, $oldStatus, 'scheduled', $actorUserId);
            }

            DB::table('audit_log')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'scope' => 'tenant',
                'branch_id' => $appointment->branch_id,
                'user_id' => $actorUserId,
                'entity_type' => 'appointment',
                'entity_id' => $appointmentId,
                'action' => 'reschedule',
                'old_values' => json_encode($oldValues),
                'new_values' => json_encode($newValues),
                'created_at' => now(),
            ]);
        });
    }
        private function createSystemNotification(string $tenantId, ?string $recipientUserId, ?string $patientId, string $appointmentId, string $type, string $subject, string $body): void
    {
        $now = now();
        DB::table('notification')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'recipient_user_id' => $recipientUserId,
            'patient_id' => $patientId,
            'appointment_id' => $appointmentId,
            'dedupe_key' => "{$type}:{$appointmentId}",
            'channel' => 'in_app',
            'notification_type' => $type,
            'subject' => $subject,
            'body' => $body,
            'status' => 'sent', // D6: in_app notifications have status = sent
            'scheduled_at' => $now,
            'sent_at' => $now,
            'read_at' => null,
            'error_message' => null,
            'created_at' => $now,
            'recipient_key' => $recipientUserId ?? $patientId,
            'retry_count' => 0,
        ]);
    }


}
