<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PlatformOwnerSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('PLATFORM_OWNER_EMAIL');
        $password = env('PLATFORM_OWNER_PASSWORD');

        if (! $email || ! $password) {
            throw new \RuntimeException('Set PLATFORM_OWNER_EMAIL and PLATFORM_OWNER_PASSWORD in .env');
        }

        $roleId = DB::table('role')
            ->whereNull('tenant_id')
            ->where('name', 'Platform Owner')
            ->value('id');

        if (! $roleId) {
            throw new \RuntimeException('Platform Owner role not found. Run RoleSeeder first.');
        }

        $existing = DB::table('app_user')->where('email', $email)->first();

        if ($existing) {
            $userId = $existing->id;
        } else {
            $userId = (string) Str::uuid();

            DB::table('app_user')->insert([
                'id' => $userId,
                'email' => $email,
                'password_hash' => Hash::make($password),
                'first_name' => 'Platform',
                'last_name' => 'Owner',
                'is_active' => true,
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Platform role: tenant_id NULL, branch_id NULL, not added to tenant_user
        DB::table('user_role')->insertOrIgnore([
            'id' => (string) Str::uuid(),
            'tenant_id' => null,
            'user_id' => $userId,
            'role_id' => $roleId,
            'branch_id' => null,
            'assigned_by' => null,
            'assigned_at' => now(),
        ]);
    }
}
