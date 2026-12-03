<?php

declare(strict_types=1);

/**
 * Page de liste Filament des bibliothèques pairs enrichie du bouton d'action « Tester maintenant » (story A9).
 * Permet à l'administrateur de lancer immédiatement la commande `babel:verifier-pairs` sans attendre la prochaine minute du scheduler.
 * Point clé oral : réutilise exactement la même commande Artisan que le planificateur (`Artisan::call('babel:verifier-pairs')`), sans dupliquer la logique réseau.
 */

namespace App\Filament\Resources\Bibliotheques\Pages;

use App\Filament\Resources\Bibliotheques\BibliothequeResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Artisan;

/**
 * Liste des bibliothèques avec déclenchement manuel de la sonde réseau dans l'en-tête.
 */
class ListBibliotheques extends ListRecords
{
    protected static string $resource = BibliothequeResource::class;

    /**
     * Ajoute le bouton « Tester maintenant » exécutant `babel:verifier-pairs` et affichant le compte-rendu en notification.
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('tester_maintenant')
                ->label('Tester maintenant')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->action(function (): void {
                    Artisan::call('babel:verifier-pairs');
                    $output = trim(Artisan::output());

                    Notification::make()
                        ->title('Vérification des pairs terminée')
                        ->body($output !== '' ? $output : 'Les pairs ont été vérifiés.')
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
