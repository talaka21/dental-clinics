<?php

namespace App\Filament\Platform\Resources;

use App\Filament\Platform\Resources\TenantResource\Pages;
use App\Models\Tenant;
use App\Services\TenantFeatureService;
use App\Services\TenantLifecycleService;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $modelLabel = 'Clinic';

    protected static ?string $pluralModelLabel = 'Clinics';

    public static function canCreate(): bool
    {
        // Creation goes through TenantProvisioningService only (custom page)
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
                    ->color(fn (string $state): string => match ($state) {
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
                Tables\Actions\Action::make('features')
                    ->label('Features')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->modalHeading(fn ($record) => 'Features: ' . $record->tenant_code)
                    ->modalContent(fn ($record) => view('filament.platform.partials.tenant-features', [
                        'rows' => DB::table('tenant_feature')
                            ->join('feature', 'feature.id', '=', 'tenant_feature.feature_id')
                            ->where('tenant_feature.tenant_id', $record->id)
                            ->get(['feature.code', 'feature.limit_unit', 'tenant_feature.limit_value', 'tenant_feature.valid_until', 'tenant_feature.enabled']),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),

                Tables\Actions\Action::make('editFeature')
                    ->label('Edit limit')
                    ->icon('heroicon-o-pencil-square')
                    ->form([
                        Forms\Components\Select::make('feature_code')
                            ->label('Feature')
                            ->required()
                            ->options(fn () => DB::table('feature')->pluck('code', 'code')),
                        Forms\Components\TextInput::make('limit_value')
                            ->label('Limit value (blank = unlimited)')
                            ->numeric()
                            ->minValue(0),
                        Forms\Components\DatePicker::make('valid_until')
                            ->label('Valid until (monthly features only)'),
                    ])
                    ->action(function (array $data, $record) {
                        $limit = ($data['limit_value'] ?? '') === ''
                            ? null
                            : (float) $data['limit_value'];

                        try {
                            app(TenantFeatureService::class)->update(
                                $record->id,
                                $data['feature_code'],
                                $limit,
                                $data['valid_until'] ?? null,
                                Auth::id(),
                            );
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Could not update feature')
                                ->body(collect($e->errors())->flatten()->implode(' '))
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('Feature updated')
                            ->body($data['feature_code'] . ' → ' . ($limit ?? 'unlimited'))
                            ->success()
                            ->send();
                    }),

                Tables\Actions\ActionGroup::make([
                    self::lifecycleAction('suspend', 'Suspend', 'heroicon-o-pause-circle', 'danger', true,
                        fn ($record) => in_array($record->status, ['trial', 'active'])),
                    self::lifecycleAction('reactivate', 'Reactivate', 'heroicon-o-play-circle', 'success', false,
                        fn ($record) => $record->status === 'suspended'),
                    self::lifecycleAction('activate', 'Activate (convert trial)', 'heroicon-o-check-badge', 'success', false,
                        fn ($record) => $record->status === 'trial'),
                    self::lifecycleAction('cancel', 'Cancel contract', 'heroicon-o-x-circle', 'danger', true,
                        fn ($record) => in_array($record->status, ['trial', 'active', 'suspended'])),

                    Tables\Actions\Action::make('archive')
                        ->label('Archive')
                        ->icon('heroicon-o-archive-box')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->visible(fn ($record) => $record->status === 'cancelled')
                        ->action(function ($record) {
                            try {
                                app(TenantLifecycleService::class)->archive($record->id, Auth::id());
                            } catch (ValidationException $e) {
                                Notification::make()
                                    ->title('Failed')
                                    ->body(collect($e->errors())->flatten()->implode(' '))
                                    ->danger()
                                    ->send();

                                return;
                            }

                            Notification::make()->title('Clinic archived')->success()->send();
                        }),
                ]),
            ])
            ->bulkActions([]);
    }

    private static function lifecycleAction(
        string $name,
        string $label,
        string $icon,
        string $color,
        bool $askReason,
        \Closure $visible
    ): Tables\Actions\Action {
        $action = Tables\Actions\Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->requiresConfirmation()
            ->visible($visible);

        if ($askReason) {
            $action->form([
                Forms\Components\Textarea::make('reason')
                    ->label('Reason')
                    ->required()
                    ->maxLength(500),
            ]);
        }

        return $action->action(function (array $data, $record) use ($name, $label) {
            try {
                app(TenantLifecycleService::class)->change(
                    $record->id,
                    $name,
                    Auth::id(),
                    $data['reason'] ?? null
                );
            } catch (ValidationException $e) {
                Notification::make()
                    ->title("Could not {$name}")
                    ->body(collect($e->errors())->flatten()->implode(' '))
                    ->danger()
                    ->send();

                return;
            }

            Notification::make()->title("{$label} done")->success()->send();
        });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenants::route('/'),
        ];
    }
}
