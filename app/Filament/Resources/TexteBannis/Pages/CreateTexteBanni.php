<?php

declare(strict_types=1);

namespace App\Filament\Resources\TexteBannis\Pages;

use App\Filament\Resources\TexteBannis\TexteBanniResource;
use App\Services\BabelService;
use Filament\Resources\Pages\CreateRecord;

class CreateTexteBanni extends CreateRecord
{
    protected static string $resource = TexteBanniResource::class;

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
