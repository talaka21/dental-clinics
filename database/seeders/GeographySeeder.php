<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GeographySeeder extends Seeder
{
    public function run(): void
    {
        // ---------- الدولة ----------
        DB::table('country')->updateOrInsert(
            ['code' => 'SY'],
            [
                'name'             => 'Syria',
                'name_ar'          => 'سوريا',
                'default_timezone' => 'Asia/Damascus',
                'currency_code'    => 'SYP',
                'is_active'        => true,
            ]
        );

        // ---------- المحافظات (14) ----------
        $governorates = [
            ['Damascus',    'دمشق'],
            ['Rif Dimashq', 'ريف دمشق'],
            ['Aleppo',      'حلب'],
            ['Homs',        'حمص'],
            ['Hama',        'حماة'],
            ['Latakia',     'اللاذقية'],
            ['Tartus',      'طرطوس'],
            ['Idlib',       'إدلب'],
            ['Deir ez-Zor', 'دير الزور'],
            ['Raqqa',       'الرقة'],
            ['Hasakah',     'الحسكة'],
            ['Daraa',       'درعا'],
            ['As-Suwayda',  'السويداء'],
            ['Quneitra',    'القنيطرة'],
        ];

        foreach ($governorates as [$name, $nameAr]) {
            $exists = DB::table('governorate')
                ->where('country_code', 'SY')
                ->where('name', $name)
                ->first();

            if ($exists) {
                DB::table('governorate')->where('id', $exists->id)->update([
                    'name_ar'   => $nameAr,
                    'is_active' => true,
                ]);
            } else {
                DB::table('governorate')->insert([
                    'id'           => (string) Str::uuid(),
                    'country_code' => 'SY',
                    'name'         => $name,
                    'name_ar'      => $nameAr,
                    'is_active'    => true,
                ]);
            }
        }
    }
}
