<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatientService
{
    /**
     * البحث عن مرضى مشابهين داخل نفس العيادة (برقم الهوية، الهاتف، أو الاسم الكامل)
     */
    public function findSimilar(string $tenantId, array $data): array
    {
        $query = DB::table('patient')
            ->where('tenant_id', $tenantId)
            ->where('status', '!=', 'archived');

        $hasCondition = false;

        $query->where(function ($q) use ($data, &$hasCondition) {
            if (! empty($data['national_id'])) {
                $q->orWhere('national_id', $data['national_id']);
                $hasCondition = true;
            }
            if (! empty($data['phone'])) {
                $q->orWhere('phone', $data['phone']);
                $hasCondition = true;
            }
            if (! empty($data['first_name']) && ! empty($data['last_name'])) {
                $q->orWhere(function ($nameQ) use ($data) {
                    $nameQ->where('first_name', $data['first_name'])
                          ->where('last_name', $data['last_name']);
                });
                $hasCondition = true;
            }
        });

        if (! $hasCondition) {
            return [];
        }

        return $query->get([
            'id',
            'patient_number',
            'first_name',
            'last_name',
            'phone',
            'national_id',
            'date_of_birth',
            'status',
        ])->all();
    }

    public function create(string $tenantId, array $data, ?string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId) {
            $id = (string) Str::uuid();
            $now = now();

            // توليد رقم مريض تسلسلي خاص بالعيادة (PAT-0001)
            $count = DB::table('patient')->where('tenant_id', $tenantId)->lockForUpdate()->count();
            $patientNumber = 'PAT-' . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);

            DB::table('patient')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'patient_number' => $patientNumber,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'phone' => $data['phone'],
                'national_id' => $data['national_id'] ?? null,
                'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit($tenantId, $actorUserId, 'create', $id, [
                'patient_number' => $patientNumber,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'],
            ]);

            return $id;
        });
    }

    public function update(string $tenantId, string $patientId, array $data, ?string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $patientId, $data, $actorUserId) {
            $patient = DB::table('patient')
                ->where('id', $patientId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $patient) {
                throw ValidationException::withMessages(['patient' => 'Patient not found.']);
            }

            $fields = array_intersect_key($data, array_flip([
                'first_name', 'last_name', 'date_of_birth', 'gender',
                'phone', 'national_id', 'emergency_contact_name',
                'emergency_contact_phone', 'email', 'address',
            ]));

            $fields['updated_at'] = now();

            DB::table('patient')->where('id', $patientId)->update($fields);

            $this->audit($tenantId, $actorUserId, 'update', $patientId, $fields);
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

            DB::table('patient')->where('id', $patientId)->update([
                'status' => 'archived',
                'updated_at' => now(),
            ]);

            $this->audit($tenantId, $actorUserId, 'archive', $patientId, ['status' => 'archived']);
        });
    }

    private function audit(string $tenantId, ?string $userId, string $action, string $entityId, array $new): void
    {
        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'tenant',
            'user_id' => $userId,
            'entity_type' => 'patient',
            'entity_id' => $entityId,
            'action' => $action,
            'new_values' => json_encode($new),
            'created_at' => now(),
        ]);
    }
}
