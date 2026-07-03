<?php

namespace App\Filament\Resources\JoinCodes\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class JoinCodesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Code')->badge()->copyable()->weight('bold'),
                TextColumn::make('structure.display_name')->label('Structure')->sortable(),
                TextColumn::make('cohort.label')->label('Cohorte')->placeholder('—'),
                TextColumn::make('label')->label('Libellé')->placeholder('—'),
                TextColumn::make('status')->label('Statut')->badge()
                    ->color(fn (string $state) => $state === 'active' ? 'success' : 'gray'),
                TextColumn::make('expires_at')->label('Expire')->date()->placeholder('—'),
            ])
            ->recordActions([
                Action::make('poster')
                    ->label('Poster')
                    ->icon(Heroicon::OutlinedQrCode)
                    ->url(fn ($record) => route('org.join-code.poster', $record))
                    ->openUrlInNewTab(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([]),
            ]);
    }
}
