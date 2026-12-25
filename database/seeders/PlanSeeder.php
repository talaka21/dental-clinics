<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $planId = DB::table('plan')->where('code', 'standard')->value('id') ?? (string) Str::uuid();

        DB::table('plan')->updateOrInsert(
            ['code' => 'standard'],
            ['id' => $planId, 'name' => 'Standard', 'is_active' => true]
        );

        $features = DB::table('feature')->get(['id', 'code']);

        foreach ($features as $f) {
            $limit = match ($f->code) {
                'branches' => 10,
                'users' => 20,
                'providers' => 10,
                'file_storage' => 10,
                default => null, // الرسائل الشهرية: بدون حد من الخطة
            };

            DB::table('plan_feature')->updateOrInsert(
                ['plan_id' => $planId, 'feature_id' => $f->id],
                ['limit_value' => $limit]
            );
        }
    }
}
