<?php

namespace App\Filament\Resources\JoinCodes\Pages;

use App\Filament\Resources\JoinCodes\JoinCodeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditJoinCode extends EditRecord
{
    protected static string $resource = JoinCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
