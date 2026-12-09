<?php

namespace App\Filament\Platform\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ClinicStatusChart extends ChartWidget
{
    protected static ?string $heading = 'Clinic Distribution';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = [
        'md' => 1,
        'xl' => 2,
    ];

    protected static ?string $maxHeight = '270px';

    protected function getData(): array
    {
        $active = DB::table('tenant')->whereNull('deleted_at')->where('status', 'active')->count();
        $trial = DB::table('tenant')->whereNull('deleted_at')->where('status', 'trial')->count();
        $suspended = DB::table('tenant')->whereNull('deleted_at')->where('status', 'suspended')->count();
        $cancelled = DB::table('tenant')->whereNull('deleted_at')->where('status', 'cancelled')->count();

        return [
            'datasets' => [
                [
                    'label' => 'Clinics',
                    'data' => [$active, $trial, $suspended, $cancelled],
                    'backgroundColor' => [
                        '#0f766e', // Primary Teal (Active)
                        '#14b8a6', // Light Teal (Trial)
                        '#f59e0b', // Amber (Suspended)
                        '#cbd5e1', // Slate (Cancelled)
                    ],

                    'borderRadius' => 14,
                    'barThickness' => 42,
                ],
            ],
            'labels' => ['Active', 'Trial', 'Suspended', 'Cancelled'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
