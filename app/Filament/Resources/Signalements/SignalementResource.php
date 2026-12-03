<?php

declare(strict_types=1);

/**
 * Ressource Filament de modération des signalements (`/admin/signalements`, story A4).
 * Affiche un badge de navigation indiquant le nombre de signalements `en_attente` à traiter par l'administrateur.
 * Point clé oral : relie la file des signalements publics (`POST /app/signalements`) au masquage effectif des annotations, collections ou liens courts.
 */

namespace App\Filament\Resources\Signalements;

use App\Filament\Resources\Signalements\Pages\CreateSignalement;
use App\Filament\Resources\Signalements\Pages\EditSignalement;
use App\Filament\Resources\Signalements\Pages\ListSignalements;
use App\Filament\Resources\Signalements\Schemas\SignalementForm;
use App\Filament\Resources\Signalements\Tables\SignalementsTable;
use App\Models\Signalement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

/**
 * Ressource d'administration pour le traitement des signalements utilisateurs.
 */
class SignalementResource extends Resource
{
    protected static ?string $model = Signalement::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-flag';

    protected static ?string $navigationLabel = 'Signalements';

    protected static ?string $modelLabel = 'signalement';

    protected static ?string $pluralModelLabel = 'signalements';

    protected static ?int $navigationSort = 2;

    /** Affiche dans le menu latéral le compteur des signalements encore en attente. */
    public static function getNavigationBadge(): ?string
    {
        $count = Signalement::where('statut', 'en_attente')->count();

        return $count > 0 ? (string) $count : null;
    }

    /** Colore le badge en orange (`warning`) pour attirer l'attention du modérateur. */
    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    /** Configure le formulaire de consultation/édition via `SignalementForm`. */
    public static function form(Schema $schema): Schema
    {
        return SignalementForm::configure($schema);
    }

    /** Configure le tableau et les actions de modération (Masquer & Traiter, Rétablir, Rejeter). */
    public static function table(Table $table): Table
    {
        return SignalementsTable::configure($table);
    }

    /** Aucune relation imbriquée sur cette ressource. */
    public static function getRelations(): array
    {
        return [];
    }

    /** Déclare les routes Filament de la ressource. */
    public static function getPages(): array
    {
        return [
            'index' => ListSignalements::route('/'),
            'create' => CreateSignalement::route('/create'),
            'edit' => EditSignalement::route('/{record}/edit'),
        ];
    }
}
