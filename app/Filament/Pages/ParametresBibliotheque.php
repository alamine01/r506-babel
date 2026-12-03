<?php

declare(strict_types=1);

/**
 * Page dédiée du back-office Filament (`/admin/parametres-bibliotheque`, story A8).
 * Permet à l'administrateur de modifier à chaud le nom, la description et l'ouverture des inscriptions de la bibliothèque.
 * Point clé oral : délègue la persistance et l'invalidation du cache à `ParametresBibliothequeService` pour mettre à jour `/identite` et `/app/infos` instantanément.
 */

namespace App\Filament\Pages;

use App\Services\ParametresBibliothequeService;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;

/**
 * Formulaire Livewire/Filament de configuration générale de la bibliothèque locale.
 */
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

    /**
     * Pré-remplit le formulaire avec les valeurs dynamiques actuelles (base ou repli `config/babel_app.php`).
     */
    public function mount(ParametresBibliothequeService $parametres): void
    {
        $this->form->fill([
            'nom' => $parametres->nom(),
            'description' => $parametres->description(),
            'inscriptions_ouvertes' => $parametres->inscriptionsOuvertes(),
        ]);
    }

    /**
     * Déclare le schéma Filament v5 des champs modifiables (`nom`, `description`, `inscriptions_ouvertes`).
     */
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

    /**
     * Enregistre les réglages en base, invalide le cache et affiche une notification de confirmation.
     */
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
