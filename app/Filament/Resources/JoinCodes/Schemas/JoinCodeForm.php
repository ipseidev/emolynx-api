<?php

namespace App\Filament\Resources\JoinCodes\Schemas;

use App\Models\Cohort;
use App\Models\Structure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class JoinCodeForm
{
    public static function configure(Schema $schema): Schema
    {
        $orgId = Auth::guard('org_admin')->user()?->org_id;

        return $schema->components([
            Select::make('structure_id')
                ->label('Structure')
                ->options(fn () => Structure::where('org_id', $orgId)->pluck('display_name', 'id'))
                ->searchable()
                ->required(),
            Select::make('cohort_id')
                ->label('Cohorte / équipe (optionnel)')
                ->options(fn () => Cohort::where('org_id', $orgId)->pluck('label', 'id'))
                ->searchable(),
            TextInput::make('label')
                ->label('Libellé (ex. « Poster salle de pause »)')
                ->maxLength(60),
            Select::make('status')
                ->label('Statut')
                ->options(['active' => 'Actif', 'revoked' => 'Révoqué'])
                ->default('active')
                ->required(),
            DatePicker::make('expires_at')->label('Expire le (optionnel)'),
            TextInput::make('code')
                ->label('Code')
                ->helperText('Généré automatiquement, à afficher via le poster.')
                ->disabled()
                ->dehydrated(false)
                ->visibleOn('edit'),
        ]);
    }
}
