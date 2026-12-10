<?php

namespace App\Filament\Clinic\Resources\PatientResource\Pages;

use App\Filament\Clinic\Resources\PatientResource;
use App\Services\PatientService;
use Filament\Actions;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ListPatients extends ListRecords
{
    protected static string $resource = PatientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('registerPatient')
                ->label('New Patient')
                ->icon('heroicon-o-user-plus')
                ->modalWidth('2xl')
                ->form([
                    Grid::make(2)->schema([
                        TextInput::make('first_name')
                            ->label('First Name')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('last_name')
                            ->label('Last Name')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('phone')
                            ->label('Phone')
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('national_id')
                            ->label('National ID')
                            ->maxLength(50),
                        DatePicker::make('date_of_birth')
                            ->label('Date of Birth')
                            ->maxDate(now()),
                        Select::make('gender')
                            ->label('Gender')
                            ->options([
                                'male' => 'Male',
                                'female' => 'Female',
                            ]),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('patient_number')
                            ->label('File Number (leave blank for auto PT-XXXX)')
                            ->maxLength(50),
                        TextInput::make('emergency_contact_name')
                            ->label('Emergency Contact Name')
                            ->maxLength(255),
                        TextInput::make('emergency_contact_phone')
                            ->label('Emergency Contact Phone')
                            ->maxLength(30),
                    ]),
                    Textarea::make('address')
                        ->label('Address')
                        ->rows(2),
                    Checkbox::make('force_create')
                        ->label('Confirm creation despite similar patient (override duplicate warning)')
                        ->default(false),
                ])
                ->action(function (array $data) {
                    try {
                        $id = app(PatientService::class)->create(
                            app('currentTenant')->id,
                            $data,
                            Auth::id(),
                            (bool) ($data['force_create'] ?? false),
                        );
                    } catch (ValidationException $e) {
                        $errors = $e->errors();
                        $isDuplicateWarning = isset($errors['duplicate_warning']);

                        Notification::make()
                            ->title($isDuplicateWarning ? 'Duplicate Patient Warning' : 'Cannot register patient')
                            ->body(collect($errors)->flatten()->implode(' '))
                            ->color($isDuplicateWarning ? 'warning' : 'danger')
                            ->persistent()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Patient registered successfully')
                        ->success()
                        ->send();
                }),
        ];
    }
}
