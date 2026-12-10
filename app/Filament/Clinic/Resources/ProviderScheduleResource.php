<?php

namespace App\Filament\Clinic\Resources;

use App\Filament\Clinic\Resources\ProviderScheduleResource\Pages;
use App\Models\ProviderSchedule;
use App\Services\ProviderScheduleService;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProviderScheduleResource extends Resource
{
    protected static ?string $model = ProviderSchedule::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $modelLabel = 'Schedule';

    protected static ?string $pluralModelLabel = 'Provider Schedules';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('tenant_id', app('currentTenant')->id);
    }

    public static function table(Table $table): Table
    {
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('provider_id')
                    ->label('Provider')
                    ->formatStateUsing(function (string $state): string {
                        $p = DB::table('provider')
                            ->leftJoin('app_user', 'app_user.id', '=', 'provider.user_id')
                            ->where('provider.id', $state)
                            ->first(['provider.provider_type', 'provider.specialty', 'app_user.first_name', 'app_user.last_name']);
                        if (! $p) return '—';
                        $name = trim("{$p->first_name} {$p->last_name}");
                        return ($name !== '' ? $name : ucfirst($p->provider_type)) . ($p->specialty ? " ({$p->specialty})" : '');
                    }),
                Tables\Columns\TextColumn::make('branch_id')
                    ->label('Branch')
                    ->formatStateUsing(fn (string $state): string => DB::table('clinic_branch')->where('id', $state)->value('name') ?? '—'),
                Tables\Columns\TextColumn::make('weekday')
                    ->label('Day')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => $days[$state] ?? (string) $state),
                Tables\Columns\TextColumn::make('start_time')->label('Start'),
                Tables\Columns\TextColumn::make('end_time')->label('End'),
                Tables\Columns\TextColumn::make('slot_minutes')->label('Slot (min)'),
                Tables\Columns\IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->defaultSort('weekday')
            ->actions([
                Tables\Actions\Action::make('deactivate')
                    ->label('Deactivate')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => (bool) $record->is_active)
                    ->action(function ($record) {
                        app(ProviderScheduleService::class)->deactivate(app('currentTenant')->id, $record->id, Auth::id());
                        Notification::make()->title('Schedule deactivated')->success()->send();
                    }),
            ])
            ->bulkActions([]);
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProviderSchedules::route('/'),
        ];
    }
}
