<?php

namespace App\Filament\Clinic\Resources\StaffResource\Pages;

use App\Filament\Clinic\Resources\StaffResource;
use App\Models\TenantUser;
use App\Services\StaffService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;
use Filament\Forms\Components\CheckboxList;

class CreateStaff extends CreateRecord
{
    protected static string $resource = StaffResource::class;

    public function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('email')->email()->required()->maxLength(255),
            TextInput::make('first_name')->label('First name')->required()->maxLength(100),
            TextInput::make('last_name')->label('Last name')->required()->maxLength(100),
            TextInput::make('password')->password()->required()->minLength(10)
                ->helperText('Used only if the account does not exist yet.'),
            Select::make('role_id')
                ->label('Role')
                ->required()
                ->options(fn() => DB::table('role')
                    ->where('role_scope', 'tenant')
                    ->where(fn($q) => $q->whereNull('tenant_id')
                        ->orWhere('tenant_id', app('currentTenant')->id))
                    ->pluck('name', 'id')),


            CheckboxList::make('branch_ids')
                ->label('Branches')
                ->required()
                ->options(fn() => DB::table('clinic_branch')
                    ->where('tenant_id', app('currentTenant')->id)
                    ->where('is_active', true)
                    ->pluck('name', 'id'))
                ->columns(2),
        ]);
    }

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        app(StaffService::class)->create(
            app('currentTenant')->id,
            $data,
            $data['role_id'],
            $data['branch_ids'],
            \Illuminate\Support\Facades\Auth::id(),
        );

        return new TenantUser();
    }
}
