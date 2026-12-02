<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FeatureSeeder extends Seeder
{
    public function run(): void
    {
        $features = [
            ['sms_notifications', 'SMS notifications', 'count', 'monthly'],
            ['whatsapp_notifications', 'WhatsApp notifications', 'count', 'monthly'],
            ['email_notifications', 'Email notifications', 'count', 'monthly'],
            ['file_storage', 'File storage', 'storage', 'continuous'],
            ['branches', 'Clinic branches', 'count', 'continuous'],
            ['users', 'Active users', 'count', 'continuous'],
            ['providers', 'Providers', 'count', 'continuous'],
        ];

        foreach ($features as [$code, $name, $limitUnit, $pricingType]) {
            $existing = DB::table('feature')->where('code', $code)->first();

            if ($existing) {
                DB::table('feature')->where('id', $existing->id)->update([
                    'name' => $name,
                    'pricing_type' => $pricingType,
                    'limit_unit' => $limitUnit,
                ]);
            } else {
                DB::table('feature')->insert([
                    'id' => (string) Str::uuid(),
                    'code' => $code,
                    'name' => $name,
                    'pricing_type' => $pricingType,
                    'limit_unit' => $limitUnit,
                    'is_active' => true,
                ]);
            }
        }
    }
}
