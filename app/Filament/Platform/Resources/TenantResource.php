<?php

namespace App\Filament\Platform\Resources;

use App\Filament\Platform\Resources\TenantResource\Pages;
use App\Models\Tenant;
use App\Services\PlatformUserService;
use App\Services\TenantFeatureService;
use App\Services\TenantLifecycleService;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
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
                Tables\Actions\Action::make('details')
                    ->label('Details')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn($record) => 'Clinic Details: ' . $record->tenant_code)
                    ->modalContent(function ($record) {
                        $subscription = DB::table('tenant_subscription')
                            ->join('plan', 'plan.id', '=', 'tenant_subscription.plan_id')
                            ->where('tenant_subscription.tenant_id', $record->id)
                            ->orderByDesc('tenant_subscription.created_at')
                            ->first([
                                'plan.name as plan_name',
                                'plan.code as plan_code',
                                'tenant_subscription.status',
                                'tenant_subscription.period_start',
                                'tenant_subscription.period_end',
                            ]);

                        $lastPayment = Schema::hasTable('tenant_payment_event')
                            ? DB::table('tenant_payment_event')
                            ->where('tenant_id', $record->id)
                            ->orderByDesc('received_at')
                            ->first(['event_type', 'status', 'received_at'])
                            : null;

                        $stats = [
                            'branches' => DB::table('clinic_branch')->where('tenant_id', $record->id)->where('is_active', true)->count(),
                            'users' => DB::table('tenant_user')->where('tenant_id', $record->id)->where('status', 'active')->count(),
                            'features' => DB::table('tenant_feature')->where('tenant_id', $record->id)->where('enabled', true)->count(),
                        ];

                        return view('filament.platform.partials.tenant-details', [
                            'tenant' => $record,
                            'subscription' => $subscription,
                            'lastPayment' => $lastPayment,
                            'stats' => $stats,
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),

                Tables\Actions\Action::make('features')
                    ->label('Features')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->modalHeading(fn($record) => 'Features: ' . $record->tenant_code)
                    ->modalContent(fn($record) => view('filament.platform.partials.tenant-features', [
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
                            ->options(fn() => DB::table('feature')->pluck('code', 'code')),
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

                Tables\Actions\Action::make('resetTotp')
                    ->label('Reset user TOTP')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('This disables two-factor for the selected user and signs them out. They must set up TOTP again after signing in.')
                    ->form([
                        Forms\Components\Select::make('user_id')
                            ->label('User')
                            ->required()
                            ->options(fn($record) => DB::table('tenant_user')
                                ->join('app_user', 'app_user.id', '=', 'tenant_user.user_id')
                                ->where('tenant_user.tenant_id', $record->id)
                                ->where('app_user.otp_enabled', true)
                                ->selectRaw("app_user.id, CONCAT(app_user.first_name, ' ', app_user.last_name, ' (', app_user.email, ')') as label")
                                ->pluck('label', 'id')
                                ->all()),
                        Forms\Components\Textarea::make('reason')
                            ->label('Reason (how identity was verified)')
                            ->required()
                            ->minLength(10)
                            ->maxLength(500),
                    ])
                    ->action(function (array $data, $record) {
                        try {
                            app(PlatformUserService::class)->resetTotp(
                                $record->id,
                                $data['user_id'],
                                $data['reason'],
                                Auth::id(),
                            );
                        } catch (ValidationException $e) {
                            Notification::make()
                                ->title('Could not reset TOTP')
                                ->body(collect($e->errors())->flatten()->implode(' '))
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()->title('TOTP reset for user')->success()->send();
                    }),

                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('editOwnerFields')
                        ->label('Edit Owner Info')
                        ->icon('heroicon-o-identification')
                        ->fillForm(fn($record) => [
                            'legal_name' => $record->legal_name,
                            'country_code' => $record->country_code,
                            'currency_code' => $record->currency_code,
                        ])
                        ->form([
                            Forms\Components\TextInput::make('legal_name')
                                ->label('Legal Name')
                                ->required()
                                ->maxLength(255),
                            Forms\Components\TextInput::make('country_code')
                                ->label('Country Code (ISO 2-letter, e.g. SY, AE)')
                                ->required()
                                ->length(2),
                            Forms\Components\TextInput::make('currency_code')
                                ->label('Currency Code (ISO 3-letter, e.g. SYP, USD)')
                                ->required()
                                ->length(3),
                        ])
                        ->action(function (array $data, $record) {
                            $old = [
                                'legal_name' => $record->legal_name,
                                'country_code' => $record->country_code,
                                'currency_code' => $record->currency_code,
                            ];

                            $new = [
                                'legal_name' => $data['legal_name'],
                                'country_code' => strtoupper($data['country_code']),
                                'currency_code' => strtoupper($data['currency_code']),
                            ];

                            DB::transaction(function () use ($record, $old, $new) {
                                DB::table('tenant')
                                    ->where('id', $record->id)
                                    ->update(array_merge($new, ['updated_at' => now()]));

                                DB::table('audit_log')->insert([
                                    'id' => (string) Str::uuid(),
                                    'tenant_id' => $record->id,
                                    'scope' => 'platform',
                                    'user_id' => Auth::id(),
                                    'entity_type' => 'tenant',
                                    'entity_id' => $record->id,
                                    'action' => 'update',
                                    'old_values' => json_encode($old),
                                    'new_values' => json_encode($new),
                                    'ip_address' => request()->ip(),
                                    'user_agent' => request()->userAgent(),
                                    'created_at' => now(),
                                ]);
                            });
                            Notification::make()
                                ->title('Clinic owner fields updated')
                                ->success()
                                ->send();
                        }),
                    self::lifecycleAction(
                        'suspend',
                        'Suspend',
                        'heroicon-o-pause-circle',
                        'danger',
                        true,
                        fn($record) => in_array($record->status, ['trial', 'active'])
                    ),
                    self::lifecycleAction(
                        'reactivate',
                        'Reactivate',
                        'heroicon-o-play-circle',
                        'success',
                        false,
                        fn($record) => $record->status === 'suspended'
                    ),
                    self::lifecycleAction(
                        'activate',
                        'Activate (convert trial)',
                        'heroicon-o-check-badge',
                        'success',
                        false,
                        fn($record) => $record->status === 'trial'
                    ),
                    self::lifecycleAction(
                        'cancel',
                        'Cancel contract',
                        'heroicon-o-x-circle',
                        'danger',
                        true,
                        fn($record) => in_array($record->status, ['trial', 'active', 'suspended'])
                    ),
                    Tables\Actions\Action::make('archive')
                        ->label('Archive')
                        ->icon('heroicon-o-archive-box')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->visible(fn($record) => $record->status === 'cancelled')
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
