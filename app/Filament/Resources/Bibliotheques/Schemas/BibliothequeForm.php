<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bibliotheques\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BibliothequeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('identifiant')
                    ->label('Identifiant')
                    ->required()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true),
                TextInput::make('nom')
                    ->label('Nom')
                    ->required()
                    ->maxLength(100),
                Textarea::make('description')
                    ->label('Description')
                    ->maxLength(1000)
                    ->default(''),
                TextInput::make('url_api')
                    ->label('URL de l\'API')
                    ->url()
                    ->required()
                    ->placeholder('https://pair.example/api/v1'),
                TextInput::make('application_web')
                    ->label('Application Web')
                    ->url()
                    ->nullable()
                    ->placeholder('https://pair.example'),
            ]);
    }
}
