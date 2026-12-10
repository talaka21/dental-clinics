<?php

namespace App\Filament\Clinic\Resources\ProviderResource\Pages;

use App\Filament\Clinic\Resources\ProviderResource;
use App\Models\Provider;
use App\Services\ProviderService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class CreateProvider extends CreateRecord
{
    protected static string $resource = ProviderResource::class;

    public function form(Form $form): Form
    {
        return $form->schema([
            Select::make('provider_type')
                ->label('Type')
                ->required()
                ->options([
                    'dentist' => 'Dentist',
                    'hygienist' => 'Hygienist',
                ]),
            TextInput::make('specialty')->label('Specialty')->maxLength(100),
            TextInput::make('license_number')->label('License number')->maxLength(100),
            Select::make('user_id')
                ->label('Linked staff account (optional)')
                ->searchable()
                ->options(fn () => DB::table('tenant_user')
                    ->join('app_user', 'app_user.id', '=', 'tenant_user.user_id')
                    ->where('tenant_user.tenant_id', app('currentTenant')->id)
                    ->where('tenant_user.status', 'active')
                    ->selectRaw("app_user.id, CONCAT(app_user.first_name, ' ', app_user.last_name, ' (', app_user.email, ')') as label")
                    ->pluck('label', 'app_user.id')),
            Toggle::make('is_active')->label('Active')->default(true),
        ])->columns(2);
    }

           protected function handleRecordCreation(array $data): Model
    {
        $id = app(ProviderService::class)->create(
            app('currentTenant')->id,
            $data,
            Auth::id(),
        );

        return \App\Models\Provider::findOrFail($id);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }


}
