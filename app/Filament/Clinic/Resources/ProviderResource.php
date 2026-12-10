<?php

namespace App\Filament\Clinic\Resources;

use App\Filament\Clinic\Resources\ProviderResource\Pages;
use App\Models\Provider;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ProviderResource extends Resource
{
    protected static ?string $model = Provider::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-circle';

    protected static ?string $modelLabel = 'Provider';

    protected static ?string $pluralModelLabel = 'Providers';

    // Every query is scoped to the current clinic
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('tenant_id', app('currentTenant')->id);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('provider_type')->label('Type')->badge()->searchable(),
                Tables\Columns\TextColumn::make('specialty')->label('Specialty')->placeholder('—'),
                Tables\Columns\TextColumn::make('license_number')->label('License')->placeholder('—'),
                Tables\Columns\IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->defaultSort('provider_type')
            ->actions([])
            ->bulkActions([]);
    }

    public static function canDelete($record): bool
    {
        return false; // deactivation only, history is kept
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProviders::route('/'),
            'create' => Pages\CreateProvider::route('/create'),
        ];
    }
}
