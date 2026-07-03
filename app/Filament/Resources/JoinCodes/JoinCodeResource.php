<?php

namespace App\Filament\Resources\JoinCodes;

use App\Filament\Resources\JoinCodes\Pages\CreateJoinCode;
use App\Filament\Resources\JoinCodes\Pages\EditJoinCode;
use App\Filament\Resources\JoinCodes\Pages\ListJoinCodes;
use App\Filament\Concerns\BelongsToCurrentOrg;
use App\Filament\Resources\JoinCodes\Schemas\JoinCodeForm;
use App\Filament\Resources\JoinCodes\Tables\JoinCodesTable;
use App\Models\JoinCode;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class JoinCodeResource extends Resource
{
    use BelongsToCurrentOrg;

    protected static ?string $model = JoinCode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?string $navigationLabel = 'Codes d\'accès';

    protected static ?string $modelLabel = 'code d\'accès';

    protected static ?string $pluralModelLabel = 'codes d\'accès';

    public static function form(Schema $schema): Schema
    {
        return JoinCodeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JoinCodesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJoinCodes::route('/'),
            'create' => CreateJoinCode::route('/create'),
            'edit' => EditJoinCode::route('/{record}/edit'),
        ];
    }
}
