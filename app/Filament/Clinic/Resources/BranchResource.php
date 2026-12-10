<?php

namespace App\Filament\Clinic\Resources;

use App\Filament\Clinic\Resources\BranchResource\Pages;
use App\Models\ClinicBranch;
use App\Services\BranchService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BranchResource extends Resource
{
    protected static ?string $model = ClinicBranch::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $modelLabel = 'Branch';

    protected static ?string $pluralModelLabel = 'Branches';

    // Every query is scoped to the current clinic (never trust the request)
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('tenant_id', app('currentTenant')->id);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('code')
                ->label('Code')
                ->required()
                ->maxLength(50)
                ->alphaDash()
                ->rule(fn ($record) => function (string $attribute, $value, \Closure $fail) use ($record) {
                    $exists = ClinicBranch::query()
                        ->where('tenant_id', app('currentTenant')->id)
                        ->where('code', $value)
                        ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                        ->exists();

                    if ($exists) {
                        $fail('This branch code is already used in this clinic.');
                    }
                }),
            Forms\Components\TextInput::make('name')->label('Name')->required()->maxLength(255),
            Forms\Components\TextInput::make('phone')->label('Phone')->tel()->maxLength(30),
            Forms\Components\TextInput::make('email')->label('Email')->email()->maxLength(255),
            Forms\Components\Textarea::make('address')->label('Address')->columnSpanFull(),
            Forms\Components\TextInput::make('timezone')
                ->label('Timezone (blank = clinic timezone)')
                ->maxLength(64),
            Forms\Components\Toggle::make('is_active')->label('Active')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Code')->searchable(),
                Tables\Columns\TextColumn::make('name')->label('Name')->searchable(),
                Tables\Columns\TextColumn::make('phone')->label('Phone'),
                Tables\Columns\TextColumn::make('timezone')->label('Timezone')->placeholder('Clinic default'),
                Tables\Columns\IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->defaultSort('code')
            ->actions([
                \Filament\Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function canDelete($record): bool
    {
        return false; // archiving via is_active only, history is kept
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBranches::route('/'),
            'create' => Pages\CreateBranch::route('/create'),
            'edit' => Pages\EditBranch::route('/{record}/edit'),
        ];
    }
}
