<?php

declare(strict_types=1);

/**
 * Ressource Filament gérant la modération par textes bannis (`/admin/texte-bannis`, stories A6 et A7).
 * Unifie les bannissements créés localement (immédiatement `applique`) et ceux reçus des pairs du réseau (en statut `en_attente`).
 * Point clé oral : le badge rouge affiche uniquement les propositions reçues des pairs en attente de validation humaine.
 */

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

/**
 * Ressource d'administration pour le modèle `TexteBanni`.
 */
class TexteBanniResource extends Resource
{
    protected static ?string $model = TexteBanni::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-no-symbol';

    protected static ?string $navigationLabel = 'Textes bannis';

    protected static ?string $modelLabel = 'texte banni';

    protected static ?string $pluralModelLabel = 'textes bannis';

    protected static ?int $navigationSort = 3;

    /** Compte les textes bannis transmis par des pairs en attente de décision de l'administrateur (story A7). */
    public static function getNavigationBadge(): ?string
    {
        $count = TexteBanni::where('origine', 'pair')->where('statut', 'en_attente')->count();

        return $count > 0 ? (string) $count : null;
    }

    /** Colore le badge en rouge (`danger`). */
    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    /** Configure le formulaire d'ajout d'un bannissement local via `TexteBanniForm`. */
    public static function form(Schema $schema): Schema
    {
        return TexteBanniForm::configure($schema);
    }

    /** Configure le tableau avec filtres d'origine/statut et actions `Appliquer` / `Rejeter`. */
    public static function table(Table $table): Table
    {
        return TexteBannisTable::configure($table);
    }

    /** Aucune relation imbriquée sur cette ressource. */
    public static function getRelations(): array
    {
        return [];
    }

    /** Déclare les pages CRUD Filament de la ressource. */
    public static function getPages(): array
    {
        return [
            'index' => ListTexteBannis::route('/'),
            'create' => CreateTexteBanni::route('/create'),
            'edit' => EditTexteBanni::route('/{record}/edit'),
        ];
    }
}
