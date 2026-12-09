<?php

namespace App\Filament\Platform\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class PlatformStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalClinics = DB::table('tenant')->whereNull('deleted_at')->count();
        $activeClinics = DB::table('tenant')->whereNull('deleted_at')->where('status', 'active')->count();
        $trialClinics = DB::table('tenant')->whereNull('deleted_at')->where('status', 'trial')->count();
        $suspendedClinics = DB::table('tenant')->whereNull('deleted_at')->where('status', 'suspended')->count();

        $activeUsers = DB::table('tenant_user')->where('status', 'active')->count();
        $activeFeatures = DB::table('feature')->where('is_active', true)->count();
        $totalFeatures = DB::table('feature')->count();

        return [
            Stat::make('Total Clinics', $totalClinics)
                ->description("{$activeClinics} active • {$trialClinics} trial • {$suspendedClinics} suspended")
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('primary'),

            Stat::make('Active Clinic Users', $activeUsers)
                ->description('Staff & admins across all clinics')
                ->descriptionIcon('heroicon-m-users')
                ->color('success'),

            Stat::make('Feature Bank', "{$activeFeatures} / {$totalFeatures}")
                ->description('Active platform capabilities')
                ->descriptionIcon('heroicon-m-squares-2x2')
                ->color('info'),
        ];
    }
}
