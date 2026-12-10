<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatientService
{
    public function findPotentialDuplicates(string $tenantId, array $data): array
    {
        $query = DB::table('patient')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->where(function ($q) use ($data) {
                $hasCondition = false;

                if (! empty($data['phone'])) {
                    $q->orWhere('phone', trim($data['phone']));
                    $hasCondition = true;
                }

                if (! empty($data['national_id'])) {
                    $q->orWhere('national_id', trim($data['national_id']));
                    $hasCondition = true;
                }

                if (! empty($data['first_name']) && ! empty($data['last_name'])) {
                    $q->orWhere(function ($nameQ) use ($data) {
                        $nameQ->where('first_name', trim($data['first_name']))
                              ->where('last_name', trim($data['last_name']));
                    });
                    $hasCondition = true;
                }

                if (! $hasCondition) {
                    $q->whereRaw('1 = 0');
                }
            });

        return $query->get(['patient_number', 'first_name', 'last_name', 'phone', 'national_id'])->all();
    }

    public function create(string $tenantId, array $data, ?string $actorUserId, bool $force = false): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId, $force) {
            if (! $force) {
                $duplicates = $this->findPotentialDuplicates($tenantId, $data);
                if (! empty($duplicates)) {
                    $first = $duplicates[0];
                    throw ValidationException::withMessages([
                        'duplicate_warning' => "Possible duplicate patient found: {$first->first_name} {$first->last_name} ({$first->patient_number}). Check 'Confirm creation despite similar patient' to proceed.",
                    ]);
                }
            }

            // Generate next sequential patient_number for this tenant (with lockForUpdate)
            $count = DB::table('patient')
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->count();

            $patientNumber = ! empty($data['patient_number'])
                ? trim($data['patient_number'])
                : 'PT-' . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);

            if (DB::table('patient')->where('tenant_id', $tenantId)->where('patient_number', $patientNumber)->exists()) {
                throw ValidationException::withMessages([
                    'patient_number' => "Patient number {$patientNumber} is already in use in this clinic.",
                ]);
            }

            $id = (string) Str::uuid();
            $now = now();

            $record = [
                'id' => $id,
                'tenant_id' => $tenantId,
                'patient_number' => $patientNumber,
                'first_name' => trim($data['first_name']),
                'last_name' => trim($data['last_name']),
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'phone' => ! empty($data['phone']) ? trim($data['phone']) : null,
                'national_id' => ! empty($data['national_id']) ? trim($data['national_id']) : null,
                'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
                'email' => ! empty($data['email']) ? trim($data['email']) : null,
                'address' => $data['address'] ?? null,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            DB::table('patient')->insert($record);

            DB::table('audit_log')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'scope' => 'tenant',
                'user_id' => $actorUserId,
                'entity_type' => 'patient',
                'entity_id' => $id,
                'action' => 'create',
                'new_values' => json_encode(['patient_number' => $patientNumber, 'name' => "{$record['first_name']} {$record['last_name']}"]),
                'created_at' => $now,
            ]);

            return $id;
        });
    }

    public function archive(string $tenantId, string $patientId, ?string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $patientId, $actorUserId) {
            $patient = DB::table('patient')
                ->where('id', $patientId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $patient || $patient->status === 'archived') {
                throw ValidationException::withMessages(['patient' => 'Patient is already archived or not found.']);
            }

            DB::table('patient')
                ->where('id', $patientId)
                ->update(['status' => 'archived', 'updated_at' => now()]);

            DB::table('audit_log')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'scope' => 'tenant',
                'user_id' => $actorUserId,
                'entity_type' => 'patient',
                'entity_id' => $patientId,
                'action' => 'archive',
                'old_values' => json_encode(['status' => 'active']),
                'new_values' => json_encode(['status' => 'archived']),
                'created_at' => now(),
            ]);
        });
    }
}
