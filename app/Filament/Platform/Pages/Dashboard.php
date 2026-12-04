<?php

namespace App\Filament\Platform\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $title = 'Platform Dashboard';
    protected static ?string $navigationLabel = 'Dashboard';
}
