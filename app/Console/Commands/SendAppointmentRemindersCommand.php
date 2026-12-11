<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SendAppointmentRemindersCommand extends Command
{
    protected $signature = 'appointments:send-reminders';
    protected $description = 'Create reminder notifications for upcoming confirmed/scheduled appointments (US-SCH-04)';

    public function handle(): int
    {
        $now = now();
        $windowEnd = $now->copy()->addHours(24);

        $appointments = DB::table('appointment')
            ->whereIn('status', ['scheduled', 'confirmed'])
            ->whereBetween('starts_at', [$now, $windowEnd])
            ->get();

        $created = 0;

        foreach ($appointments as $appt) {
            $dedupeKey = "appointment_reminder:{$appt->id}";
            $exists = DB::table('notification')
                ->where('tenant_id', $appt->tenant_id)
                ->where('dedupe_key', $dedupeKey)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('notification')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $appt->tenant_id,
                'recipient_user_id' => null,
                'patient_id' => $appt->patient_id,
                'appointment_id' => $appt->id,
                'dedupe_key' => $dedupeKey,
                'channel' => 'in_app',
                'notification_type' => 'appointment_reminder',
                'subject' => 'Upcoming Appointment Reminder',
                'body' => "Reminder: You have an appointment scheduled at {$appt->starts_at}.",
                'status' => 'sent',
                'scheduled_at' => $now,
                'sent_at' => $now,
                'read_at' => null,
                'error_message' => null,
                'created_at' => $now,
                'recipient_key' => $appt->patient_id,
                'retry_count' => 0,
            ]);

            $created++;
        }

        $this->info("Created {$created} reminder notification(s).");
        return self::SUCCESS;
    }
}
