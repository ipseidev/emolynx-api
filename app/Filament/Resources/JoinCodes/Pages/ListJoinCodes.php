<?php

namespace App\Filament\Resources\JoinCodes\Pages;

use App\Filament\Resources\JoinCodes\JoinCodeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListJoinCodes extends ListRecords
{
    protected static string $resource = JoinCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
