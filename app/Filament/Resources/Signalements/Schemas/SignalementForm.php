<?php

declare(strict_types=1);

namespace App\Filament\Resources\Signalements\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SignalementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('cible_type')
                    ->label('Type de cible')
                    ->options([
                        'annotation' => 'Annotation',
                        'collection' => 'Collection',
                        'lien_court' => 'Lien court',
                    ])
                    ->required(),
                TextInput::make('cible_id')
                    ->label('Identifiant de la cible')
                    ->required(),
                Textarea::make('motif')
                    ->label('Motif')
                    ->required()
                    ->maxLength(500),
                Select::make('statut')
                    ->label('Statut')
                    ->options([
                        'en_attente' => 'En attente',
                        'traite' => 'Traité',
                        'rejete' => 'Rejeté',
                    ])
                    ->required()
                    ->default('en_attente'),
            ]);
    }
}
