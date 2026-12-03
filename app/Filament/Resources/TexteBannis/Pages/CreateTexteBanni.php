<?php

declare(strict_types=1);

/**
 * Page Filament de création d'un texte banni local (story A6).
 * Intercepte la saisie brute avant insertion en base pour normaliser le texte et calculer son empreinte SHA-256.
 * Point clé oral : utilise `BabelService::normaliser($texte, 'exact')` afin que la détection corresponde exactement à l'alphabet des pages Babel.
 */

namespace App\Filament\Resources\TexteBannis\Pages;

use App\Filament\Resources\TexteBannis\TexteBanniResource;
use App\Services\BabelService;
use Filament\Resources\Pages\CreateRecord;

/**
 * Formulaire de création d'un bannissement local avec normalisation F3 automatique.
 */
class CreateTexteBanni extends CreateRecord
{
    protected static string $resource = TexteBanniResource::class;

    /**
     * Normalise le texte (F3 mode `exact`), calcule `empreinte = sha256(texte)` et fixe `origine = 'locale'`, `statut = 'applique'`.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $babelService = app(BabelService::class);
        $texteNormalise = $babelService->normaliser((string) ($data['texte'] ?? ''), 'exact');

        $data['texte'] = $texteNormalise;
        $data['empreinte'] = hash('sha256', $texteNormalise);
        $data['origine'] = 'locale';
        $data['statut'] = 'applique';
        $data['banni_le'] = now();

        return $data;
    }
}
