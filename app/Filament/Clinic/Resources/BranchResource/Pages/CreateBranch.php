<?php

namespace App\Filament\Clinic\Resources\BranchResource\Pages;

use App\Filament\Clinic\Resources\BranchResource;
use App\Services\BranchService;
use Filament\Resources\Pages\CreateRecord;

class CreateBranch extends CreateRecord
{
    protected static string $resource = BranchResource::class;

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        return app(BranchService::class)->create(app('currentTenant')->id, $data, auth()->id());
    }
}
