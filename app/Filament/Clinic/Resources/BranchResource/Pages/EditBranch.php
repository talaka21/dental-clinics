<?php

namespace App\Filament\Clinic\Resources\BranchResource\Pages;

use App\Filament\Clinic\Resources\BranchResource;
use Filament\Resources\Pages\EditRecord;

class EditBranch extends EditRecord
{
    protected static string $resource = BranchResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // tenant_id and code ownership stay server-side; code uniqueness checked in the rule
        unset($data['tenant_id']);

        return $data;
    }
}
