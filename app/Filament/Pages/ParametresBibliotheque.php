<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Services\ParametresBibliothequeService;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

class ParametresBibliotheque extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Paramètres';

    protected static ?string $title = 'Paramètres de la bibliothèque';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.parametres-bibliotheque';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(ParametresBibliothequeService $parametres): void
    {
        $this->form->fill([
            'nom' => $parametres->nom(),
            'description' => $parametres->description(),
            'inscriptions_ouvertes' => $parametres->inscriptionsOuvertes(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nom')
                    ->label('Nom de la bibliothèque')
                    ->required()
                    ->maxLength(100),
                Textarea::make('description')
                    ->label('Description')
                    ->maxLength(1000)
                    ->rows(4),
                Toggle::make('inscriptions_ouvertes')
                    ->label('Inscriptions ouvertes')
                    ->helperText('Lorsque désactivé, les nouvelles inscriptions renvoient HTTP 403 ERR_REGISTRATION_CLOSED.'),
            ])
            ->statePath('data');
    }

    public function enregistrer(ParametresBibliothequeService $parametres): void
    {
        $state = $this->form->getState();

        $parametres->mettreAJour(
            (string) ($state['nom'] ?? ''),
            (string) ($state['description'] ?? ''),
            (bool) ($state['inscriptions_ouvertes'] ?? false),
        );

        Notification::make()
            ->title('Paramètres enregistrés')
            ->body('Les routes /identite et /app/infos reflètent désormais ces modifications.')
            ->success()
            ->send();
    }
}
