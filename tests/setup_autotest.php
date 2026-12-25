<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// password: from environment if provided by the runner, otherwise random
$pass = getenv('AUTOTEST_PASS') ?: ('AutoRun_' . bin2hex(random_bytes(6)) . 'Aa1');
$hash = Hash::make($pass);

$tenantId = DB::table('tenant')->where('tenant_code', 'CLINIC1')->value('id');
if (! $tenantId) {
    fwrite(STDERR, "CLINIC1 not found\n");
    exit(1);
}
$branchIds = DB::table('clinic_branch')->where('tenant_id', $tenantId)->pluck('id')->all();

$accounts = [
    ['email' => 'autotest@clinic1.test',     'role' => 'admin',             'first' => 'Auto', 'last' => 'Admin',   'provider' => false],
    ['email' => 'autotest_sec@clinic1.test', 'role' => 'secretary',         'first' => 'Auto', 'last' => 'Sec',     'provider' => false],
    ['email' => 'autotest_fin@clinic1.test', 'role' => 'financial manager', 'first' => 'Auto', 'last' => 'Finance', 'provider' => false],
    ['email' => 'autotest_den@clinic1.test', 'role' => 'dentist',           'first' => 'Auto', 'last' => 'Dentist', 'provider' => true],
];

foreach ($accounts as $acc) {
    $userId = DB::table('app_user')->where('email', $acc['email'])->value('id');
    if (! $userId) {
        $userId = (string) Str::uuid();
        DB::table('app_user')->insert([
            'id' => $userId, 'email' => $acc['email'], 'password_hash' => $hash,
            'first_name' => $acc['first'], 'last_name' => $acc['last'],
            'is_active' => true, 'otp_enabled' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    } else {
        DB::table('app_user')->where('id', $userId)->update([
            'password_hash' => $hash, 'is_active' => true, 'deleted_at' => null,
            'otp_enabled' => false, 'otp_secret' => null, 'otp_recovery_codes' => null,
            'updated_at' => now(),
        ]);
    }

    // system roles have tenant_id NULL, so look at both tenant roles and system roles
    $roleId = DB::table('role')
        ->where(fn ($q) => $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id'))
        ->where('role_scope', 'tenant')
        ->whereRaw('LOWER(name) = ?', [$acc['role']])
        ->value('id');
    if (! $roleId) {
        fwrite(STDERR, "Role not found: {$acc['role']}\n");
        exit(1);
    }

    if (DB::table('tenant_user')->where('tenant_id', $tenantId)->where('user_id', $userId)->exists()) {
        DB::table('tenant_user')->where('tenant_id', $tenantId)->where('user_id', $userId)->update(['status' => 'active']);
    } else {
        $tu = ['id' => (string) Str::uuid(), 'tenant_id' => $tenantId, 'user_id' => $userId, 'status' => 'active'];
        if (Schema::hasColumn('tenant_user', 'joined_at'))  $tu['joined_at'] = now();
        if (Schema::hasColumn('tenant_user', 'created_at')) $tu['created_at'] = now();
        DB::table('tenant_user')->insert($tu);
    }

    DB::table('user_role')->where('tenant_id', $tenantId)->where('user_id', $userId)->delete();
    $ur = ['id' => (string) Str::uuid(), 'tenant_id' => $tenantId, 'user_id' => $userId, 'role_id' => $roleId];
    if (Schema::hasColumn('user_role', 'assigned_at')) $ur['assigned_at'] = now();
    DB::table('user_role')->insert($ur);

    foreach ($branchIds as $bId) {
        $exists = DB::table('user_branch')
            ->where('tenant_id', $tenantId)->where('user_id', $userId)->where('branch_id', $bId)->exists();
        if (! $exists) {
            $ub = ['tenant_id' => $tenantId, 'user_id' => $userId, 'branch_id' => $bId];
            if (Schema::hasColumn('user_branch', 'id')) $ub['id'] = (string) Str::uuid();
            DB::table('user_branch')->insert($ub);
        }
    }

    if ($acc['provider'] && ! DB::table('provider')->where('tenant_id', $tenantId)->where('user_id', $userId)->exists()) {
        $row = ['id' => (string) Str::uuid(), 'tenant_id' => $tenantId, 'user_id' => $userId, 'is_active' => true];
        if (Schema::hasColumn('provider', 'provider_type')) $row['provider_type'] = 'dentist';
        if (Schema::hasColumn('provider', 'specialty'))     $row['specialty'] = 'General Dentistry';
        if (Schema::hasColumn('provider', 'created_at'))    { $row['created_at'] = now(); }
        if (Schema::hasColumn('provider', 'updated_at'))    { $row['updated_at'] = now(); }
        DB::table('provider')->insert($row);
    }
}

$patientId = DB::table('patient')->where('tenant_id', $tenantId)->value('id');
$whSecret  = (string) config('services.stripe.webhook_secret');
if ($whSecret === '') {
    fwrite(STDERR, "services.stripe.webhook_secret is empty. Set STRIPE_WEBHOOK_SECRET in .env and run php artisan config:clear\n");
    exit(1);
}

// last line must be the JSON (run-all-checks.ps1 reads Select-Object -Last 1)
echo json_encode([
    'pass'       => $pass,
    'tenant_id'  => $tenantId,
    'patient_id' => $patientId,
    'wh_secret'  => $whSecret,
]);
