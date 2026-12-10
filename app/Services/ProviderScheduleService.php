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
            if ($data['end_time'] <= $data['start_time']) {
                throw ValidationException::withMessages(['end_time' => 'End time must be after start time.']);
            }

            if ((int) $data['slot_minutes'] <= 0) {
                throw ValidationException::withMessages(['slot_minutes' => 'Slot duration must be greater than 0 minutes.']);
            }

            if (! empty($data['valid_to']) && $data['valid_to'] < $data['valid_from']) {
                throw ValidationException::withMessages(['valid_to' => 'Valid to date must be on or after valid from date.']);
            }

            // Check overlapping active schedules for the same provider & weekday
            $overlapExists = DB::table('provider_schedule')
                ->where('tenant_id', $tenantId)
                ->where('provider_id', $data['provider_id'])
                ->where('weekday', (int) $data['weekday'])
                ->where('is_active', true)
                ->where('start_time', '<', $data['end_time'])
                ->where('end_time', '>', $data['start_time'])
                ->where(function ($q) use ($data) {
                    $q->whereNull('valid_to')
                      ->orWhere('valid_to', '>=', $data['valid_from']);
                })
                ->when(! empty($data['valid_to']), function ($q) use ($data) {
                    $q->where('valid_from', '<=', $data['valid_to']);
                })
                ->lockForUpdate()
                ->exists();

            if ($overlapExists) {
                throw ValidationException::withMessages([
                    'start_time' => 'This provider already has an overlapping active schedule on this weekday.',
                ]);
            }

            $id = (string) Str::uuid();

            $record = [
                'id' => $id,
                'tenant_id' => $tenantId,
                'branch_id' => $data['branch_id'],
                'provider_id' => $data['provider_id'],
                'weekday' => (int) $data['weekday'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'slot_minutes' => (int) $data['slot_minutes'],
                'valid_from' => $data['valid_from'],
                'valid_to' => $data['valid_to'] ?? null,
                'is_active' => true,
            ];

            DB::table('provider_schedule')->insert($record);

            DB::table('audit_log')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'scope' => 'tenant',
                'user_id' => $actorUserId,
                'entity_type' => 'provider_schedule',
                'entity_id' => $id,
                'action' => 'create',
                'new_values' => json_encode($record),
                'created_at' => now(),
            ]);

            return $id;
        });
    }

    public function deactivate(string $tenantId, string $scheduleId, ?string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $scheduleId, $actorUserId) {
            DB::table('provider_schedule')
                ->where('id', $scheduleId)
                ->where('tenant_id', $tenantId)
                ->update(['is_active' => false]);

            DB::table('audit_log')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'scope' => 'tenant',
                'user_id' => $actorUserId,
                'entity_type' => 'provider_schedule',
                'entity_id' => $scheduleId,
                'action' => 'deactivate',
                'new_values' => json_encode(['is_active' => false]),
                'created_at' => now(),
            ]);
        });
    }
}
