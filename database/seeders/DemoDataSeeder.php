<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoDataSeeder skipped in production.');
            return;
        }

        $password = env('SEED_ADMIN_PASS') ?: getenv('SEED_ADMIN_PASS');
        if (! $password) {
            throw new RuntimeException('Set SEED_ADMIN_PASS in .env before running DemoDataSeeder.');
        }

        $passwordHash = Hash::make($password);

        for ($n = 1; $n <= 4; $n++) {
            $tenantCode = 'CLINIC' . $n;
            $tenant = DB::table('tenant')->where('tenant_code', $tenantCode)->first();

            if (! $tenant) {
                $this->command?->warn("{$tenantCode} not found. Run DemoSeeder first.");
                continue;
            }

            DB::transaction(function () use ($n, $tenant, $tenantCode, $passwordHash) {
                $this->seedTenant($n, $tenant, $passwordHash);
            });

            $this->command?->info("{$tenantCode} demo data seeded (branches, staff, dentist, schedule, patients, appointments).");
        }
    }

    private function seedTenant(int $n, object $tenant, string $passwordHash): void
    {
        $tenantId = $tenant->id;
        $adminUserId = DB::table('app_user')->where('email', "admin@clinic{$n}.test")->value('id');

        // 1. Branches
        $branches = [
            ['code' => 'BR-MAIN', 'name' => "Clinic {$n} - Main Branch", 'phone' => "0933000{$n}01", 'address' => 'Main Street, Central District'],
            ['code' => 'BR-WEST', 'name' => "Clinic {$n} - West Branch", 'phone' => "0933000{$n}02", 'address' => 'West Avenue, Building 12'],
        ];

        $branchIds = [];
        foreach ($branches as $b) {
            $existing = DB::table('clinic_branch')
                ->where('tenant_id', $tenantId)
                ->where('code', $b['code'])
                ->value('id');

            if ($existing) {
                $branchIds[$b['code']] = $existing;
                continue;
            }

            $bId = (string) Str::uuid();
            DB::table('clinic_branch')->insert([
                'id'         => $bId,
                'tenant_id'  => $tenantId,
                'code'       => $b['code'],
                'name'       => $b['name'],
                'phone'      => $b['phone'],
                'email'      => strtolower($b['code']) . "@clinic{$n}.test",
                'address'    => $b['address'],
                'timezone'   => $tenant->timezone ?? 'Asia/Damascus',
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $branchIds[$b['code']] = $bId;
        }

        $allBranchIds = array_values($branchIds);
        $mainBranchId = $branchIds['BR-MAIN'];

        if ($adminUserId) {
            foreach ($allBranchIds as $bId) {
                $this->ensureUserBranch($tenantId, $adminUserId, $bId);
            }
        }

        // 2. Staff and dentist
        $staffList = [
            ['email' => "dentist1@clinic{$n}.test",  'role' => 'dentist',           'first' => 'Dr. Tareq', 'last' => "Hassan {$n}",  'is_dentist' => true],
            ['email' => "secretary@clinic{$n}.test", 'role' => 'secretary',         'first' => 'Lina',      'last' => "Mansour {$n}", 'is_dentist' => false],
            ['email' => "finance@clinic{$n}.test",   'role' => 'financial manager', 'first' => 'Samer',     'last' => "Khoury {$n}",  'is_dentist' => false],
        ];

        $providerId = null;

        foreach ($staffList as $s) {
            $userId = DB::table('app_user')->where('email', $s['email'])->value('id');
            if (! $userId) {
                $userId = (string) Str::uuid();
                DB::table('app_user')->insert([
                    'id'            => $userId,
                    'email'         => $s['email'],
                    'password_hash' => $passwordHash,
                    'first_name'    => $s['first'],
                    'last_name'     => $s['last'],
                    'is_active'     => true,
                    'otp_enabled'   => false,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
            }

            if (! DB::table('tenant_user')->where('tenant_id', $tenantId)->where('user_id', $userId)->exists()) {
                DB::table('tenant_user')->insert([
                    'id'        => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'user_id'   => $userId,
                    'status'    => 'active',
                    'joined_at' => now(),          // tenant_user has no created_at
                ]);
            }

            // system roles have tenant_id NULL, so search tenant roles and system roles
            $roleId = DB::table('role')
                ->where(fn ($q) => $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id'))
                ->where('role_scope', 'tenant')
                ->whereRaw('LOWER(name) = ?', [$s['role']])
                ->value('id');

            if (! $roleId) {
                throw new RuntimeException("Role not found: {$s['role']}. Run RoleSeeder first.");
            }

            if (! DB::table('user_role')->where('tenant_id', $tenantId)->where('user_id', $userId)->where('role_id', $roleId)->exists()) {
                DB::table('user_role')->insert([
                    'id'          => (string) Str::uuid(),
                    'tenant_id'   => $tenantId,
                    'user_id'     => $userId,
                    'role_id'     => $roleId,
                    'assigned_by' => $adminUserId,
                    'assigned_at' => now(),
                ]);
            }

            foreach ($allBranchIds as $bId) {
                $this->ensureUserBranch($tenantId, $userId, $bId);
            }

            if ($s['is_dentist']) {
                $providerId = DB::table('provider')
                    ->where('tenant_id', $tenantId)
                    ->where('user_id', $userId)
                    ->value('id');

                if (! $providerId) {
                    $providerId = (string) Str::uuid();
                    DB::table('provider')->insert([
                        'id'             => $providerId,
                        'tenant_id'      => $tenantId,
                        'user_id'        => $userId,
                        'provider_type'  => 'dentist',
                        'specialty'      => 'General & Restorative Dentistry',
                        'license_number' => "DEN-{$n}-1001",
                        'is_active'      => true,
                        'created_at'     => now(),
                    ]);
                }

                // Sunday (0) to Thursday (4)
                for ($day = 0; $day <= 4; $day++) {
                    $exists = DB::table('provider_schedule')
                        ->where('tenant_id', $tenantId)
                        ->where('provider_id', $providerId)
                        ->where('branch_id', $mainBranchId)
                        ->where('weekday', $day)
                        ->exists();

                    if (! $exists) {
                        DB::table('provider_schedule')->insert([
                            'id'           => (string) Str::uuid(),
                            'tenant_id'    => $tenantId,
                            'branch_id'    => $mainBranchId,
                            'provider_id'  => $providerId,
                            'weekday'      => $day,
                            'start_time'   => '09:00:00',
                            'end_time'     => '17:00:00',
                            'slot_minutes' => 30,
                            'valid_from'   => now()->subMonth()->toDateString(),
                            'valid_to'     => null,
                            'is_active'    => true,
                        ]);
                    }
                }
            }
        }

        // 3. Patients
        $patientsData = [
            ['num' => "PT-{$n}001", 'first' => 'Ahmad', 'last' => 'Nasser',  'dob' => '1992-05-14', 'gender' => 'male',   'phone' => "0944100{$n}01"],
            ['num' => "PT-{$n}002", 'first' => 'Maya',  'last' => 'Salim',   'dob' => '1988-11-22', 'gender' => 'female', 'phone' => "0944100{$n}02"],
            ['num' => "PT-{$n}003", 'first' => 'Omar',  'last' => 'Darwish', 'dob' => '2001-03-09', 'gender' => 'male',   'phone' => "0944100{$n}03"],
        ];

        $patientIds = [];
        foreach ($patientsData as $p) {
            $pId = DB::table('patient')
                ->where('tenant_id', $tenantId)
                ->where('patient_number', $p['num'])
                ->value('id');

            if (! $pId) {
                $pId = (string) Str::uuid();
                DB::table('patient')->insert([
                    'id'             => $pId,
                    'tenant_id'      => $tenantId,
                    'patient_number' => $p['num'],
                    'first_name'     => $p['first'],
                    'last_name'      => $p['last'],
                    'date_of_birth'  => $p['dob'],
                    'gender'         => $p['gender'],
                    'phone'          => $p['phone'],
                    'email'          => strtolower($p['first']) . ".{$n}@patient.test",
                    'address'        => "District {$n}, Street 5",
                    'status'         => 'active',
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
            }
            $patientIds[] = $pId;
        }

        // 4. Appointments (created_by is NOT NULL)
        $createdBy = $adminUserId
            ?? DB::table('tenant_user')->where('tenant_id', $tenantId)->value('user_id');

        if ($providerId && $createdBy && count($patientIds) >= 3) {
            $appts = [
                ['patient_id' => $patientIds[0], 'type' => 'checkup',      'starts_at' => now()->subDay()->setTime(10, 0, 0), 'ends_at' => now()->subDay()->setTime(10, 30, 0), 'status' => 'completed', 'notes' => 'Routine dental examination'],
                ['patient_id' => $patientIds[1], 'type' => 'treatment',    'starts_at' => now()->setTime(11, 0, 0),           'ends_at' => now()->setTime(11, 30, 0),           'status' => 'confirmed', 'notes' => 'Lower right molar composite filling'],
                ['patient_id' => $patientIds[2], 'type' => 'consultation', 'starts_at' => now()->addDay()->setTime(14, 0, 0), 'ends_at' => now()->addDay()->setTime(14, 30, 0), 'status' => 'scheduled', 'notes' => 'Orthodontic initial consultation'],
            ];

            foreach ($appts as $a) {
                $exists = DB::table('appointment')
                    ->where('tenant_id', $tenantId)
                    ->where('provider_id', $providerId)
                    ->where('patient_id', $a['patient_id'])
                    ->where('starts_at', $a['starts_at'])
                    ->exists();

                if (! $exists) {
                    DB::table('appointment')->insert([
                        'id'                  => (string) Str::uuid(),
                        'tenant_id'           => $tenantId,
                        'branch_id'           => $mainBranchId,
                        'patient_id'          => $a['patient_id'],
                        'provider_id'         => $providerId,
                        'appointment_type'    => $a['type'],
                        'starts_at'           => $a['starts_at'],
                        'ends_at'             => $a['ends_at'],
                        'status'              => $a['status'],
                        'cancellation_reason' => null,
                        'notes'               => $a['notes'],
                        'created_by'          => $createdBy,
                        'created_at'          => now(),
                        'updated_at'          => now(),
                    ]);
                }
            }
        }
    }

    private function ensureUserBranch(string $tenantId, string $userId, string $branchId): void
    {
        $exists = DB::table('user_branch')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->exists();

        if (! $exists) {
            DB::table('user_branch')->insert([
                'tenant_id' => $tenantId,
                'user_id'   => $userId,
                'branch_id' => $branchId,
            ]);
        }
    }
}
