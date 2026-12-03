<?php

declare(strict_types=1);

/**
 * Ressource Filament de gestion de l'annuaire des bibliothèques pairs (`/admin/bibliotheques`, story A9).
 * Permet d'ajouter/éditer les bibliothèques du réseau et de surveiller leur état de santé (`en_ligne`, `hors_ligne`, `inconnu`).
 * Point clé oral : met en évidence tout changement de clé cryptographique d'un pair (`cle_changee_le`) qui invalide les adresses pointant vers lui.
 */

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

/**
 * Ressource d'administration pour le modèle `Bibliotheque` (locale et pairs distants).
 */
class BibliothequeResource extends Resource
{
    protected static ?string $model = Bibliotheque::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-library';

    protected static ?string $navigationLabel = 'Bibliothèques pairs';

    protected static ?string $modelLabel = 'bibliothèque';

    protected static ?string $pluralModelLabel = 'bibliothèques';

    protected static ?int $navigationSort = 4;

    /** Configure le formulaire d'ajout/édition d'un pair via `BibliothequeForm`. */
    public static function form(Schema $schema): Schema
    {
        return BibliothequeForm::configure($schema);
    }

    /** Configure le tableau de supervision réseau via `BibliothequesTable`. */
    public static function table(Table $table): Table
    {
        return BibliothequesTable::configure($table);
    }

    /** Aucune relation imbriquée sur cette ressource. */
    public static function getRelations(): array
    {
        return [];
    }

    /** Déclare les pages CRUD Filament (dont `ListBibliotheques` avec le bouton « Tester maintenant »). */
    public static function getPages(): array
    {
        return [
            'index' => ListBibliotheques::route('/'),
            'create' => CreateBibliotheque::route('/create'),
            'edit' => EditBibliotheque::route('/{record}/edit'),
        ];
    }
}
