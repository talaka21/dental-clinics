<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProviderScheduleService
{
    public function create(string $tenantId, array $data, ?string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId) {
            // 1. التأكد أن الطبيب ينتمي لهذه العيادة ونشط
            $provider = DB::table('provider')
                ->where('id', $data['provider_id'])
                ->where('tenant_id', $tenantId)
                ->first();

            if (! $provider || ! $provider->is_active) {
                throw ValidationException::withMessages(['provider_id' => 'Provider must be active and belong to this clinic.']);
            }

            // 2. التأكد أن الفرع ينتمي لهذه العيادة ونشط
            $branch = DB::table('clinic_branch')
                ->where('id', $data['branch_id'])
                ->where('tenant_id', $tenantId)
                ->first();

            if (! $branch || ! $branch->is_active) {
                throw ValidationException::withMessages(['branch_id' => 'Branch must be active and belong to this clinic.']);
            }

            $validFrom = $data['valid_from'] ?? now()->toDateString();
            $validTo = $data['valid_to'] ?? null;

            // 3. فحص تداخل الأوقات لنفس الطبيب في نفس اليوم (حتى لو في فرع آخر)
            $this->assertNoOverlap(
                $tenantId,
                $data['provider_id'],
                (int) $data['weekday'],
                $data['start_time'],
                $data['end_time'],
                $validFrom,
                $validTo
            );

            $id = (string) Str::uuid();

            DB::table('provider_schedule')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'branch_id' => $data['branch_id'],
                'provider_id' => $data['provider_id'],
                'weekday' => (int) $data['weekday'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'slot_minutes' => (int) ($data['slot_minutes'] ?? 30),
                'valid_from' => $validFrom,
                'valid_to' => $validTo,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->audit($tenantId, $actorUserId, 'create', $id, [
                'provider_id' => $data['provider_id'],
                'branch_id' => $data['branch_id'],
                'weekday' => $data['weekday'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
            ]);

            return $id;
        });
    }

    public function deactivate(string $tenantId, string $scheduleId, ?string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $scheduleId, $actorUserId) {
            $schedule = DB::table('provider_schedule')
                ->where('id', $scheduleId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $schedule || ! $schedule->is_active) {
                throw ValidationException::withMessages(['schedule' => 'Schedule is already inactive or not found.']);
            }

            DB::table('provider_schedule')->where('id', $scheduleId)->update(['is_active' => false]);

            $this->audit($tenantId, $actorUserId, 'deactivate', $scheduleId, ['is_active' => false]);
        });
    }

    private function assertNoOverlap(
        string $tenantId,
        string $providerId,
        int $weekday,
        string $startTime,
        string $endTime,
        ?string $validFrom,
        ?string $validTo,
        ?string $ignoreScheduleId = null
    ): void {
        $query = DB::table('provider_schedule')
            ->where('tenant_id', $tenantId)
            ->where('provider_id', $providerId)
            ->where('weekday', $weekday)
            ->where('is_active', true)
            // تداخل الوقت: start_A < end_B AND end_A > start_B
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);

        if ($ignoreScheduleId) {
            $query->where('id', '!=', $ignoreScheduleId);
        }

        // فحص تداخل تواريخ الصلاحية (valid_from / valid_to)
        if ($validFrom) {
            $query->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $validFrom));
        }
        if ($validTo) {
            $query->where(fn ($q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', $validTo));
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'start_time' => 'Schedule overlaps with an existing active schedule for this provider on this weekday.',
            ]);
        }
    }

    private function audit(string $tenantId, ?string $userId, string $action, string $entityId, array $new): void
    {
        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'tenant',
            'user_id' => $userId,
            'entity_type' => 'provider_schedule',
            'entity_id' => $entityId,
            'action' => $action,
            'new_values' => json_encode($new),
            'created_at' => now(),
        ]);
    }
}
