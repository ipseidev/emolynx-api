<?php

namespace App\Filament\Resources\JoinCodes\Pages;

use App\Filament\Resources\JoinCodes\JoinCodeResource;
use App\Models\JoinCode;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateJoinCode extends CreateRecord
{
    protected static string $resource = JoinCodeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['org_id'] = Auth::guard('org_admin')->user()->org_id; // org du client, jamais saisi
        $data['code'] = JoinCode::generateUniqueCode();              // code auto-généré

        return $data;
    }
}
