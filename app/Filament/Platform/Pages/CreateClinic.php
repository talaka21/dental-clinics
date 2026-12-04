<?php

namespace App\Filament\Platform\Pages;

use App\Services\TenantProvisioningService;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateClinic extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-plus-circle';

    protected static ?string $navigationLabel = 'New Clinic';

    protected static ?string $title = 'Create Clinic';

    protected static string $view = 'filament.platform.pages.create-clinic';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'timezone' => 'UTC',
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Clinic')->schema([
                    TextInput::make('tenant_code')->required()->maxLength(50)->alphaDash(),
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('legal_name')->required()->maxLength(255),
                    TextInput::make('email')->required()->email()->maxLength(255),
                    TextInput::make('phone')->required()->maxLength(30),
                    TextInput::make('hostname')
                        ->label('Domain (hostname)')
                        ->required()
                        ->maxLength(255)
                        ->helperText('Example: clinic3.localhost')
                        ->regex('/^(?=.{1,255}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$|^[a-z0-9-]+\.localhost$/i')
                        ->unique('tenant_domain', 'hostname'),
                    Select::make('country_code')
                        ->label('Country')
                        ->required()
                        ->options(fn() => DB::table('country')
                            ->where('is_active', true)
                            ->pluck('name', 'code'))
                        ->live()
                        ->afterStateUpdated(function ($state, callable $set) {
                            $country = DB::table('country')->where('code', $state)->first();

                            if ($country) {
                                $set('timezone', $country->default_timezone ?? 'UTC');
                                $set('currency_code', $country->currency_code ?? '');
                            }

                            $set('governorate_id', null);
                        }),

                    Select::make('governorate_id')
                        ->label('Governorate')
                        ->required()
                        ->options(fn(callable $get) => $get('country_code')
                            ? DB::table('governorate')
                            ->where('country_code', $get('country_code'))
                            ->where('is_active', true)
                            ->pluck('name', 'id')
                            : [])
                        ->disabled(fn(callable $get) => blank($get('country_code')))
                        ->dehydrated(false),

                    TextInput::make('timezone')->required()->maxLength(64),
                    TextInput::make('currency_code')->required()->length(3)->alpha(),
                    TextInput::make('stripe_customer_id')->maxLength(255),

                    Select::make('plan_id')
                        ->label('Plan')
                        ->required()
                        ->options(fn() => DB::table('plan')->where('is_active', true)->pluck('name', 'id')),
                ])->columns(2),

                Section::make('Initial Admin')->schema([
                    TextInput::make('admin.email')->label('Admin email')->required()->email()->maxLength(255),
                    TextInput::make('admin.password')->label('Admin password')->password()->required()->minLength(10),
                    TextInput::make('admin.first_name')->label('First name')->required()->maxLength(100),
                    TextInput::make('admin.last_name')->label('Last name')->required()->maxLength(100),
                ])->columns(2),
            ])
            ->statePath('data');
    }

    public function create(TenantProvisioningService $service): void
    {
        $data = $this->form->getState();

        // governorate_id is a UI helper only; the tenant table has no such column
        unset($data['governorate_id']);

        try {
            $tenantId = $service->create($data, $data['plan_id']);
        } catch (\DomainException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
            return;
        }

        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'platform',
            'user_id' => Auth::id(),
            'entity_type' => 'tenant',
            'entity_id' => $tenantId,
            'action' => 'create',
            'created_at' => now(),
        ]);

        Notification::make()->title('Clinic created (trial)')->success()->send();

        $this->form->fill(['timezone' => 'UTC']);
    }
}
