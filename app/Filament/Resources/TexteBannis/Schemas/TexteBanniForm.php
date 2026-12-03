<?php

declare(strict_types=1);

namespace App\Filament\Resources\TexteBannis\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TexteBanniForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('texte')
                    ->label('Texte à bannir')
                    ->required()
                    ->rows(4)
                    ->helperText('Le texte sera normalisé automatiquement (mode exact) et son empreinte SHA-256 calculée à l\'enregistrement.'),
                TextInput::make('motif')
                    ->label('Motif')
                    ->maxLength(500)
                    ->nullable(),
            ]);
    }
}
