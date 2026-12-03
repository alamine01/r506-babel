<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bibliotheques\Pages;

use App\Filament\Resources\Bibliotheques\BibliothequeResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Artisan;

class ListBibliotheques extends ListRecords
{
    protected static string $resource = BibliothequeResource::class;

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
