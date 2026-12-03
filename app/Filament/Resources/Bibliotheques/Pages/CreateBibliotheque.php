<?php

declare(strict_types=1);

/**
 * Page Filament d'ajout d'une nouvelle bibliothèque pair dans l'annuaire (story A9).
 * Initialise automatiquement les valeurs par défaut contractuelles avant le premier contact réseau.
 * Point clé oral : tout nouveau pair démarre en `est_locale = false` et `etat = 'inconnu'` jusqu'à sa première vérification par `babel:verifier-pairs`.
 */

namespace App\Filament\Resources\Bibliotheques\Pages;

use App\Filament\Resources\Bibliotheques\BibliothequeResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Formulaire d'enregistrement d'un pair distant.
 */
class CreateBibliotheque extends CreateRecord
{
    protected static string $resource = BibliothequeResource::class;

    /**
     * Force `est_locale = false`, `etat = 'inconnu'`, `echecs_consecutifs = 0` et garantit une `description` non nulle.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['est_locale'] = false;
        $data['etat'] = 'inconnu';
        $data['echecs_consecutifs'] = 0;
        $data['description'] = (string) ($data['description'] ?? '');

        return $data;
    }
}
