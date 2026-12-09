<?php

namespace App\Filament\Platform\Resources;

use App\Filament\Platform\Resources\FeatureResource\Pages;
use App\Models\Feature;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FeatureResource extends Resource
{
    protected static ?string $model = Feature::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $modelLabel = 'Feature';

    protected static ?string $pluralModelLabel = 'Feature Bank';

    public static function canCreate(): bool
    {
        return false; // Handled via custom Header Action with audit_log
    }

    public static function canEdit($record): bool
    {
        return false; // Handled via custom Table Action with business rules & audit_log
    }

    public static function canDelete($record): bool
    {
        return false; // Business rule: features must not be hard-deleted
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('pricing_type')
                    ->label('Pricing Type')
                    ->badge()
                    ->color(fn(?string $state): string => match ($state) {
                        'monthly' => 'info',
                        'continuous' => 'primary',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('limit_unit')
                    ->label('Limit Unit')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->defaultSort('code')
            ->headerActions([
                Tables\Actions\Action::make('createFeature')
                    ->label('New Feature')
                    ->icon('heroicon-o-plus')
                    ->form([
                        Forms\Components\TextInput::make('code')
                            ->label('Feature Code')
                            ->placeholder('e.g. custom_reports')
                            ->required()
                            ->maxLength(100)
                            ->alphaDash()
                            ->unique(table: 'feature', column: 'code'),
                        Forms\Components\TextInput::make('name')
                            ->label('Feature Name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('pricing_type')
                            ->label('Pricing Type')
                            ->options([
                                'monthly' => 'Monthly',
                                'continuous' => 'Continuous',
                            ])
                            ->required(),
                        Forms\Components\Select::make('limit_unit')
                            ->label('Limit Unit')
                            ->options([
                                'count' => 'Count',
                                'storage' => 'Storage (MB)',
                            ])
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ])
                    ->action(function (array $data) {
                        $id = (string) Str::uuid();
                        $new = [
                            'id' => $id,
                            'code' => strtolower(trim($data['code'])),
                            'name' => trim($data['name']),
                            'pricing_type' => $data['pricing_type'],
                            'limit_unit' => $data['limit_unit'],
                            'is_active' => (bool) ($data['is_active'] ?? true),
                        ];

                        DB::transaction(function () use ($id, $new) {
                            DB::table('feature')->insert($new);

                            DB::table('audit_log')->insert([
                                'id' => (string) Str::uuid(),
                                'tenant_id' => null,
                                'scope' => 'platform',
                                'user_id' => Auth::id(),
                                'entity_type' => 'feature',
                                'entity_id' => $id,
                                'action' => 'create',
                                'old_values' => null,
                                'new_values' => json_encode($new),
                                'ip_address' => request()->ip(),
                                'user_agent' => request()->userAgent(),
                                'created_at' => now(),
                            ]);
                        });

                        Notification::make()
                            ->title('Feature created')
                            ->body("Feature {$new['code']} added to the Feature Bank.")
                            ->success()
                            ->send();
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('edit')
                    ->label('Edit')
                    ->icon('heroicon-o-pencil-square')
                    ->fillForm(fn($record) => [
                        'code' => $record->code,
                        'name' => $record->name,
                        'pricing_type' => $record->pricing_type,
                        'limit_unit' => $record->limit_unit,
                    ])
                    ->form(fn($record) => [
                        Forms\Components\TextInput::make('code')
                            ->label('Feature Code')
                            ->disabled(),
                        Forms\Components\TextInput::make('name')
                            ->label('Feature Name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('pricing_type')
                            ->label('Pricing Type')
                            ->options([
                                'monthly' => 'Monthly',
                                'continuous' => 'Continuous',
                            ])
                            ->required(),
                        Forms\Components\Select::make('limit_unit')
                            ->label('Limit Unit')
                            ->options([
                                'count' => 'Count',
                                'storage' => 'Storage (MB)',
                            ])
                            ->required()
                            ->disabled(fn() => DB::table('tenant_feature')->where('feature_id', $record->id)->exists())
                            ->helperText(fn() => DB::table('tenant_feature')->where('feature_id', $record->id)->exists()
                                ? 'Locked: cannot change unit after tenant assignments exist.'
                                : null),
                    ])
                    ->action(function (array $data, $record) {
                        $hasAssignments = DB::table('tenant_feature')->where('feature_id', $record->id)->exists();

                        $old = [
                            'name' => $record->name,
                            'pricing_type' => $record->pricing_type,
                            'limit_unit' => $record->limit_unit,
                        ];

                        $new = [
                            'name' => trim($data['name']),
                            'pricing_type' => $data['pricing_type'],
                            'limit_unit' => $hasAssignments ? $record->limit_unit : $data['limit_unit'],
                        ];

                        DB::transaction(function () use ($record, $old, $new) {
                            DB::table('feature')->where('id', $record->id)->update($new);

                            DB::table('audit_log')->insert([
                                'id' => (string) Str::uuid(),
                                'tenant_id' => null,
                                'scope' => 'platform',
                                'user_id' => Auth::id(),
                                'entity_type' => 'feature',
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
                            ->title('Feature updated')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('deactivate')
                    ->label('Deactivate')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('This will immediately block this feature for all clinics and notify affected Admins & Financial Managers.')
                    ->visible(fn($record) => (bool) $record->is_active)
                    ->action(function ($record) {
                        DB::transaction(function () use ($record) {
                            DB::table('feature')
                                ->where('id', $record->id)
                                ->update(['is_active' => false]);
                            // Scenario 5 (C-10): Affected tenants
                            $affectedQuery = DB::table('tenant_feature')
                                ->where('feature_id', $record->id);
                            if ($record->pricing_type === 'monthly') {
                                $affectedQuery->where('enabled', true);
                            }
                            $affectedTenantIds = $affectedQuery->pluck('tenant_id')->unique();
                            // Notify active Admin & Financial Manager of affected tenants (if notification table exists)
                            if ($affectedTenantIds->isNotEmpty() && Schema::hasTable('notification')) {
                                $timestamp = now()->utc()->format('YmdHis');
                                $dedupeKey = "{$record->code}:blocked:{$timestamp}";
                                $recipients = DB::table('user_role')
                                    ->join('role', 'role.id', '=', 'user_role.role_id')
                                    ->join('tenant_user', function ($join) {
                                        $join->on('tenant_user.user_id', '=', 'user_role.user_id')
                                            ->on('tenant_user.tenant_id', '=', 'user_role.tenant_id');
                                    })
                                    ->join('app_user', 'app_user.id', '=', 'user_role.user_id')
                                    ->whereIn('user_role.tenant_id', $affectedTenantIds)
                                    ->whereIn('role.name', ['Admin', 'Financial Manager'])
                                    ->where('tenant_user.status', 'active')
                                    ->where('app_user.is_active', true)
                                    ->select('user_role.tenant_id', 'user_role.user_id')
                                    ->distinct()
                                    ->get();
                                foreach ($recipients as $recipient) {
                                    DB::table('notification')->insertOrIgnore([
                                        'id' => (string) Str::uuid(),
                                        'tenant_id' => $recipient->tenant_id,
                                        'recipient_user_id' => $recipient->user_id,
                                        'recipient_key' => $recipient->user_id,
                                        'dedupe_key' => $dedupeKey,
                                        'channel' => 'in_app',
                                        'notification_type' => 'feature_blocked_by_platform',
                                        'subject' => "Feature Disabled: {$record->name}",
                                        'body' => "The platform feature '{$record->name}' ({$record->code}) has been deactivated by the Platform Owner.",
                                        'status' => 'pending',
                                        'created_at' => now(),
                                        'retry_count' => 0,
                                    ]);
                                }
                            }
                            DB::table('audit_log')->insert([
                                'id' => (string) Str::uuid(),
                                'tenant_id' => null,
                                'scope' => 'platform',
                                'user_id' => Auth::id(),
                                'entity_type' => 'feature',
                                'entity_id' => $record->id,
                                'action' => 'deactivate',
                                'old_values' => json_encode(['is_active' => true]),
                                'new_values' => json_encode(['is_active' => false]),
                                'ip_address' => request()->ip(),
                                'user_agent' => request()->userAgent(),
                                'created_at' => now(),
                            ]);
                        });
                        Notification::make()
                            ->title('Feature deactivated')
                            ->body("Feature {$record->code} is now blocked across all clinics.")
                            ->warning()
                            ->send();
                    }),
                Tables\Actions\Action::make('reactivate')
                    ->label('Reactivate')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn($record) => ! $record->is_active)
                    ->action(function ($record) {
                        DB::transaction(function () use ($record) {
                            DB::table('feature')
                                ->where('id', $record->id)
                                ->update(['is_active' => true]);
                            DB::table('audit_log')->insert([
                                'id' => (string) Str::uuid(),
                                'tenant_id' => null,
                                'scope' => 'platform',
                                'user_id' => Auth::id(),
                                'entity_type' => 'feature',
                                'entity_id' => $record->id,
                                'action' => 'reactivate',
                                'old_values' => json_encode(['is_active' => false]),
                                'new_values' => json_encode(['is_active' => true]),
                                'ip_address' => request()->ip(),
                                'user_agent' => request()->userAgent(),
                                'created_at' => now(),
                            ]);
                        });
                        Notification::make()
                            ->title('Feature reactivated')
                            ->body("Feature {$record->code} is now active.")
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([]);
    }
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFeatures::route('/'),
        ];
    }
}
