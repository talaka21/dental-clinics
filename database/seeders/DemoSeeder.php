<?php

namespace Database\Seeders;

use App\Services\TenantProvisioningService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoSeeder skipped in production.');
            return;
        }

        $planId = DB::table('plan')->where('code', 'standard')->value('id');
        if (! $planId) {
            throw new RuntimeException('Run PlanSeeder first.');
        }

        $roleExists = DB::table('role')->whereNull('tenant_id')->where('name', 'Admin')->exists();
        if (! $roleExists) {
            throw new RuntimeException('Run RoleSeeder first.');
        }

        $clinics = [
            ['n' => 1, 'tenant_code' => 'CLINIC1', 'name' => 'Clinic One',   'legal_name' => 'Clinic One',   'phone' => '0000000001', 'country_code' => 'NL', 'currency_code' => 'EUR', 'timezone' => 'UTC'],
            ['n' => 2, 'tenant_code' => 'CLINIC2', 'name' => 'Clinic Two',   'legal_name' => 'Clinic Two',   'phone' => '0000000002', 'country_code' => 'NL', 'currency_code' => 'EUR', 'timezone' => 'UTC'],
            ['n' => 3, 'tenant_code' => 'CLINIC3', 'name' => 'Clinic Three', 'legal_name' => 'Clinic Three', 'phone' => '0000000003', 'country_code' => 'NL', 'currency_code' => 'EUR', 'timezone' => 'UTC'],
            ['n' => 4, 'tenant_code' => 'CLINIC4', 'name' => 'Clinic Four',  'legal_name' => 'Clinic Four',  'phone' => '0000000004', 'country_code' => 'SY', 'currency_code' => 'SYP', 'timezone' => 'Asia/Damascus'],
        ];

        $service = app(TenantProvisioningService::class);

        // الحلقة الأولى: إنشاء العيادات والأدمن
        foreach ($clinics as $c) {
            if (DB::table('tenant')->where('tenant_code', $c['tenant_code'])->exists()) {
                $this->command?->info("{$c['tenant_code']} exists, skipped.");
                continue;
            }

        $password = env('SEED_ADMIN_PASS') ?: getenv('SEED_ADMIN_PASS');
            if (! $password) {
                throw new RuntimeException('Set SEED_ADMIN_PASS in .env before running DemoSeeder.');
            }

            $tenantId = $service->create([
                'tenant_code' => $c['tenant_code'],
                'name' => $c['name'],
                'legal_name' => $c['legal_name'],
                'email' => strtolower($c['tenant_code']) . '@example.test',
                'phone' => $c['phone'],
                'country_code' => $c['country_code'],
                'currency_code' => $c['currency_code'],
                'timezone' => $c['timezone'],
                'admin' => [
                    'email' => 'admin@clinic' . $c['n'] . '.test',
                    'password' => $password,
                    'first_name' => 'Clinic ' . $c['n'],
                    'last_name' => 'Admin',
                ],
                'hostname' => 'clinic' . $c['n'] . '.localhost',
            ], $planId);

            // بيانات تجريبية فقط
            DB::table('tenant')->where('id', $tenantId)->update(['status' => 'active']);
            DB::table('tenant_subscription')->where('tenant_id', $tenantId)->update(['status' => 'active']);

            $this->command?->info("{$c['tenant_code']} created.");
        }

        // الحلقة الثانية: ضمان الدومين للعيادات الموجودة
        foreach ($clinics as $c) {
            $tid = DB::table('tenant')->where('tenant_code', $c['tenant_code'])->value('id');
            $host = 'clinic' . $c['n'] . '.localhost';

            if ($tid && ! DB::table('tenant_domain')->where('hostname', $host)->exists()) {
                DB::table('tenant_domain')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tid,
                    'hostname' => $host,
                    'domain_type' => 'custom',
                    'is_primary' => true,
                    'is_verified' => true,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
