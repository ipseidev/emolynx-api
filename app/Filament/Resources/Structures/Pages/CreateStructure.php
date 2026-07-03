<?php

namespace App\Filament\Resources\Structures\Pages;

use App\Filament\Resources\Structures\StructureResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateStructure extends CreateRecord
{
    protected static string $resource = StructureResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['org_id'] = Auth::guard('org_admin')->user()->org_id;

        return $data;
    }
}
