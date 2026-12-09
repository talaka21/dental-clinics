<?php

namespace App\Filament\Platform\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

class PlatformHeroStats extends Widget
{
    protected static ?int $sort = 1;

    protected int | string | array $columnSpan = 'full';

    protected static string $view = 'filament.platform.widgets.platform-hero-stats';

    protected function getViewData(): array
    {
        $totalClinics = DB::table('tenant')->whereNull('deleted_at')->count();
        $activeClinics = DB::table('tenant')->whereNull('deleted_at')->where('status', 'active')->count();
        $trialClinics = DB::table('tenant')->whereNull('deleted_at')->where('status', 'trial')->count();
        $suspendedClinics = DB::table('tenant')->whereNull('deleted_at')->where('status', 'suspended')->count();

        $activeUsers = DB::table('tenant_user')->where('status', 'active')->count();
        $activeBranches = DB::table('clinic_branch')->where('is_active', true)->count();
        $activeFeatures = DB::table('feature')->where('is_active', true)->count();
        $totalFeatures = DB::table('feature')->count();

        return compact(
            'totalClinics',
            'activeClinics',
            'trialClinics',
            'suspendedClinics',
            'activeUsers',
            'activeBranches',
            'activeFeatures',
            'totalFeatures'
        );
    }
}
