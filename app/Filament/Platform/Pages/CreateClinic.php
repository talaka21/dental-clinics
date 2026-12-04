<?php

namespace App\Filament\Platform\Pages;

use App\Services\TenantProvisioningService;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class CreateClinic extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-plus-circle';

    protected static ?string $navigationLabel = 'New Clinic';

    protected static ?string $title = 'Create Clinic';

    protected static string $view = 'filament.platform.pages.create-clinic';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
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
                    TextInput::make('country_code')->required()->length(2)->alpha(),
                    TextInput::make('timezone')->required()->default('UTC')->maxLength(64),
                    TextInput::make('currency_code')->required()->length(3)->alpha(),
                    TextInput::make('stripe_customer_id')->maxLength(255),
                    Select::make('plan_id')
                        ->label('Plan')
                        ->required()
                        ->options(fn () => DB::table('plan')->where('is_active', true)->pluck('name', 'id')),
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

        try {
            $tenantId = $service->create($data, $data['plan_id']);
        } catch (\DomainException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
            return;
        }

        DB::table('audit_log')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'platform',
            'user_id' => Auth::id(),
            'entity_type' => 'tenant',
            'entity_id' => $tenantId,
            'action' => 'create',
            'created_at' => now(),
        ]);

        Notification::make()->title('Clinic created (trial)')->success()->send();

        $this->form->fill();
    }
}
