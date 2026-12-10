<?php

namespace App\Filament\Clinic\Resources\ProviderScheduleResource\Pages;

use App\Filament\Clinic\Resources\ProviderScheduleResource;
use App\Services\ProviderScheduleService;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ListProviderSchedules extends ListRecords
{
    protected static string $resource = ProviderScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('createSchedule')
                ->label('New Schedule')
                ->icon('heroicon-o-plus')
                ->modalWidth('3xl')
                ->form([
                    Grid::make(2)->schema([
                        Select::make('provider_id')
                            ->label('Provider')
                            ->required()
                            ->options(fn () => DB::table('provider')
                                ->leftJoin('app_user', 'app_user.id', '=', 'provider.user_id')
                                ->where('provider.tenant_id', app('currentTenant')->id)
                                ->where('provider.is_active', true)
                                ->selectRaw("provider.id, CONCAT(COALESCE(CONCAT(app_user.first_name, ' ', app_user.last_name), provider.provider_type), ' - ', COALESCE(provider.specialty, 'General')) as label")
                                ->pluck('label', 'provider.id')),

                        Select::make('branch_id')
                            ->label('Branch')
                            ->required()
                            ->options(fn () => DB::table('clinic_branch')
                                ->where('tenant_id', app('currentTenant')->id)
                                ->where('is_active', true)
                                ->pluck('name', 'id')),

                        TextInput::make('slot_minutes')
                            ->label('Slot Duration (minutes)')
                            ->numeric()
                            ->default(30)
                            ->minValue(5)
                            ->required(),

                        DatePicker::make('valid_from')
                            ->label('Valid From')
                            ->default(now()->toDateString())
                            ->required(),
                    ]),

                    Repeater::make('days')
                        ->label('Working Days & Hours')
                        ->addActionLabel('+ Add Another Day')
                        ->minItems(1)
                        ->defaultItems(1)
                        ->columns(3)
                        ->schema([
                            Select::make('weekday')
                                ->label('Day')
                                ->required()
                                ->options([
                                    0 => 'Sunday',
                                    1 => 'Monday',
                                    2 => 'Tuesday',
                                    3 => 'Wednesday',
                                    4 => 'Thursday',
                                    5 => 'Friday',
                                    6 => 'Saturday',
                                ]),
                            TimePicker::make('start_time')
                                ->label('From')
                                ->seconds(false)
                                ->default('09:00')
                                ->required(),
                            TimePicker::make('end_time')
                                ->label('To')
                                ->seconds(false)
                                ->default('17:00')
                                ->required(),
                        ]),
                ])
                ->action(function (array $data) {
                    $service = app(ProviderScheduleService::class);
                    $tenantId = app('currentTenant')->id;
                    $userId = Auth::id();
                    $createdCount = 0;

                    try {
                        foreach ($data['days'] as $dayRow) {
                            $service->create($tenantId, [
                                'provider_id' => $data['provider_id'],
                                'branch_id' => $data['branch_id'],
                                'weekday' => $dayRow['weekday'],
                                'start_time' => $dayRow['start_time'],
                                'end_time' => $dayRow['end_time'],
                                'slot_minutes' => $data['slot_minutes'],
                                'valid_from' => $data['valid_from'],
                                'valid_to' => null,
                            ], $userId);
                            $createdCount++;
                        }
                    } catch (ValidationException $e) {
                        Notification::make()
                            ->title('Schedule error')
                            ->body(collect($e->errors())->flatten()->implode(' '))
                            ->danger()
                            ->send();
                        return;
                    }

                    Notification::make()
                        ->title("Saved {$createdCount} schedule day(s)")
                        ->success()
                        ->send();
                }),
        ];
    }
}
