<?php

namespace App\Filament\Platform\Resources;

use App\Filament\Platform\Resources\TenantResource\Pages;
use App\Models\Tenant;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $modelLabel = 'Clinic';

    protected static ?string $pluralModelLabel = 'Clinics';

    public static function canCreate(): bool
    {
        // Creation goes through TenantProvisioningService only (custom page later)
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tenant_code')
                    ->label('Code')
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'trial' => 'warning',
                        'active' => 'success',
                        'suspended' => 'danger',
                        'cancelled' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
    \Filament\Tables\Actions\Action::make('features')
        ->label('Features')
        ->icon('heroicon-o-adjustments-horizontal')
        ->modalHeading(fn ($record) => 'Features: ' . $record->tenant_code)
        ->modalContent(fn ($record) => view('filament.platform.partials.tenant-features', [
            'rows' => \Illuminate\Support\Facades\DB::table('tenant_feature')
                ->join('feature', 'feature.id', '=', 'tenant_feature.feature_id')
                ->where('tenant_feature.tenant_id', $record->id)
                ->get(['feature.code', 'feature.limit_unit', 'tenant_feature.limit_value', 'tenant_feature.valid_until', 'tenant_feature.enabled']),
        ]))
        ->modalSubmitAction(false)
        ->modalCancelActionLabel('Close'),

    \Filament\Tables\Actions\Action::make('editFeature')
        ->label('Edit limit')
        ->icon('heroicon-o-pencil-square')
        ->form([
            \Filament\Forms\Components\Select::make('feature_code')
                ->label('Feature')
                ->required()
                ->options(fn () => \Illuminate\Support\Facades\DB::table('feature')->pluck('code', 'code')),
            \Filament\Forms\Components\TextInput::make('limit_value')
                ->label('Limit value (blank = unlimited)')
                ->numeric()
                ->minValue(0),
            \Filament\Forms\Components\DatePicker::make('valid_until')
                ->label('Valid until (monthly features only)'),
        ])
        ->action(function (array $data, $record) {
            app(\App\Services\TenantFeatureService::class)->update(
                $record->id,
                $data['feature_code'],
                $data['limit_value'] !== null ? (float) $data['limit_value'] : null,
                $data['valid_until'] ?? null,
                \Illuminate\Support\Facades\Auth::id(),
            );

            \Filament\Notifications\Notification::make()->title('Feature updated')->success()->send();
        }),
])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenants::route('/'),
        ];
    }
}
