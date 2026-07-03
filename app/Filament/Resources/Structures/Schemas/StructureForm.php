<?php

namespace App\Filament\Resources\Structures\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StructureForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('display_name')
                ->label('Nom de l\'établissement')
                ->required()
                ->maxLength(120),
            Select::make('status')
                ->label('Statut')
                ->options(['active' => 'Actif', 'archived' => 'Archivé'])
                ->default('active')
                ->required(),
        ]);
    }
}
