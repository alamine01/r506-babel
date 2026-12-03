<?php

declare(strict_types=1);

namespace App\Filament\Resources\TexteBannis;

use App\Filament\Resources\TexteBannis\Pages\CreateTexteBanni;
use App\Filament\Resources\TexteBannis\Pages\EditTexteBanni;
use App\Filament\Resources\TexteBannis\Pages\ListTexteBannis;
use App\Filament\Resources\TexteBannis\Schemas\TexteBanniForm;
use App\Filament\Resources\TexteBannis\Tables\TexteBannisTable;
use App\Models\TexteBanni;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class TexteBanniResource extends Resource
{
    protected static ?string $model = TexteBanni::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-no-symbol';

    protected static ?string $navigationLabel = 'Textes bannis';

    protected static ?string $modelLabel = 'texte banni';

    protected static ?string $pluralModelLabel = 'textes bannis';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = TexteBanni::where('origine', 'pair')->where('statut', 'en_attente')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return TexteBanniForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TexteBannisTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTexteBannis::route('/'),
            'create' => CreateTexteBanni::route('/create'),
            'edit' => EditTexteBanni::route('/{record}/edit'),
        ];
    }
}
