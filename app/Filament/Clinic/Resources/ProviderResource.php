<?php

namespace App\Filament\Clinic\Resources;

use App\Filament\Clinic\Resources\ProviderResource\Pages;
use App\Models\Provider;
use App\Services\ProviderService;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProviderResource extends Resource
{
    protected static ?string $model = Provider::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-circle';

    protected static ?string $modelLabel = 'Provider';

    protected static ?string $pluralModelLabel = 'Providers';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('tenant_id', app('currentTenant')->id);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('provider_type')
                    ->label('Type')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('user_id')
                    ->label('Linked Staff')
                    ->formatStateUsing(function (?string $state): string {
                        if (! $state) {
                            return 'External / No account';
                        }
                        $u = DB::table('app_user')->where('id', $state)->first(['first_name', 'last_name', 'email']);
                        return $u ? trim("{$u->first_name} {$u->last_name}") . " ({$u->email})" : '—';
                    }),
                Tables\Columns\TextColumn::make('specialty')
                    ->label('Specialty')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('license_number')
                    ->label('License')
                    ->placeholder('—'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->defaultSort('provider_type')
            ->actions([
                Tables\Actions\Action::make('deactivate')
                    ->label('Deactivate')
                    ->icon('heroicon-o-pause-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => (bool) $record->is_active)
                    ->action(function ($record) {
                        try {
                            app(ProviderService::class)->deactivate(app('currentTenant')->id, $record->id, Auth::id());
                        } catch (ValidationException $e) {
                            Notification::make()->title('Failed')->body(collect($e->errors())->flatten()->implode(' '))->danger()->send();
                            return;
                        }
                        Notification::make()->title('Provider deactivated')->success()->send();
                    }),

                Tables\Actions\Action::make('activate')
                    ->label('Activate')
                    ->icon('heroicon-o-play-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => ! $record->is_active)
                    ->action(function ($record) {
                        try {
                            app(ProviderService::class)->activate(app('currentTenant')->id, $record->id, Auth::id());
                        } catch (ValidationException $e) {
                            Notification::make()->title('Cannot activate')->body(collect($e->errors())->flatten()->implode(' '))->danger()->send();
                            return;
                        }
                        Notification::make()->title('Provider activated')->success()->send();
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
            'index' => Pages\ListProviders::route('/'),
            'create' => Pages\CreateProvider::route('/create'),
        ];
    }
}
