<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bibliotheques\Pages;

use App\Filament\Resources\Bibliotheques\BibliothequeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBibliotheque extends CreateRecord
{
    protected static string $resource = BibliothequeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['est_locale'] = false;
        $data['etat'] = 'inconnu';
        $data['echecs_consecutifs'] = 0;
        $data['description'] = (string) ($data['description'] ?? '');

        return $data;
    }
}
