<?php

namespace App\Filament\Platform\Widgets;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class LatestPlatformAuditLogs extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Recent Platform Activity (Audit Log)';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                // Using an anonymous Eloquent model mapped to audit_log table for Filament v3 TableWidget compatibility
                (new class extends Model {
                    protected $table = 'audit_log';
                    public $incrementing = false;
                    protected $keyType = 'string';
                })::query()
                    ->where('scope', 'platform')
                    ->orderByDesc('created_at')
                    ->limit(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Time (UTC)')
                    ->dateTime('M d, Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('action')
                    ->label('Action')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'create' => 'success',
                        'update', 'reactivate', 'activate' => 'info',
                        'suspend', 'deactivate' => 'warning',
                        'cancel', 'archive' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('entity_type')
                    ->label('Entity')
                    ->formatStateUsing(fn (string $state): string => ucfirst(str_replace('_', ' ', $state))),
                Tables\Columns\TextColumn::make('tenant_id')
                    ->label('Clinic')
                    ->formatStateUsing(function (?string $state): string {
                        if (! $state) {
                            return 'Global / Platform';
                        }
                        return DB::table('tenant')->where('id', $state)->value('tenant_code') ?? $state;
                    }),
                Tables\Columns\TextColumn::make('user_id')
                    ->label('Performed By')
                    ->formatStateUsing(function (?string $state): string {
                        if (! $state) {
                            return 'System';
                        }
                        return DB::table('app_user')->where('id', $state)->value('email') ?? $state;
                    }),
            ])
            ->paginated(false);
    }
}
