<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bibliotheques;

use App\Filament\Resources\Bibliotheques\Pages\CreateBibliotheque;
use App\Filament\Resources\Bibliotheques\Pages\EditBibliotheque;
use App\Filament\Resources\Bibliotheques\Pages\ListBibliotheques;
use App\Filament\Resources\Bibliotheques\Schemas\BibliothequeForm;
use App\Filament\Resources\Bibliotheques\Tables\BibliothequesTable;
use App\Models\Bibliotheque;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class BibliothequeResource extends Resource
{
    protected static ?string $model = Bibliotheque::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-library';

    protected static ?string $navigationLabel = 'Bibliothèques pairs';

    protected static ?string $modelLabel = 'bibliothèque';

    protected static ?string $pluralModelLabel = 'bibliothèques';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return BibliothequeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BibliothequesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBibliotheques::route('/'),
            'create' => CreateBibliotheque::route('/create'),
            'edit' => EditBibliotheque::route('/{record}/edit'),
        ];
    }
}
