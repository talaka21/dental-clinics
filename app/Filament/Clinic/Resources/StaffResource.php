<?php

namespace App\Filament\Clinic\Resources;

use App\Filament\Clinic\Resources\StaffResource\Pages;
use App\Models\TenantUser;
use App\Services\StaffService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StaffResource extends Resource
{
    protected static ?string $model = TenantUser::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $modelLabel = 'Staff member';

    protected static ?string $pluralModelLabel = 'Staff';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('tenant_user.tenant_id', app('currentTenant')->id)
            ->join('app_user', 'app_user.id', '=', 'tenant_user.user_id')
            ->select('tenant_user.*', 'app_user.email', 'app_user.first_name', 'app_user.last_name');
    }

    public static function canCreate(): bool
    {
        return true;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('first_name')->label('First name')->searchable(),
                Tables\Columns\TextColumn::make('last_name')->label('Last name')->searchable(),
                Tables\Columns\TextColumn::make('email')->label('Email')->searchable(),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge(),
                Tables\Columns\TextColumn::make('joined_at')->label('Joined')->dateTime(),
            ])
            ->actions([
                Tables\Actions\Action::make('deactivate')
                    ->label('Deactivate')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn($record) => $record->status === 'active')
                    ->action(function ($record) {
                        app(StaffService::class)->deactivate(
                            app('currentTenant')->id,
                            $record->user_id,
                            \Illuminate\Support\Facades\Auth::id(),
                        );
                    }),

                Tables\Actions\Action::make('activate')
                    ->label('Activate')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn($record) => $record->status === 'inactive')
                    ->action(function ($record) {
                        app(StaffService::class)->activate(
                            app('currentTenant')->id,
                            $record->user_id,
                            \Illuminate\Support\Facades\Auth::id(),
                        );
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStaff::route('/'),
            'create' => Pages\CreateStaff::route('/create'),
        ];
    }
}
