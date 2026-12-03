<?php

declare(strict_types=1);

/**
 * Tableau Filament des signalements avec filtres par statut/cible et actions de modération en un clic (story A4).
 * Permet de masquer le contenu signalé (`masquee`/`masque = true` + `statut = 'traite'`), de le rétablir ou de rejeter le signalement.
 * Point clé oral : un `match` polymorphique cible proprement `Annotation`, `Collection` (colonne `masquee`) ou `LienCourt` (colonne `masque`).
 */

namespace App\Filament\Resources\Signalements\Tables;

use App\Models\Annotation;
use App\Models\Collection;
use App\Models\LienCourt;
use App\Models\Signalement;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Configure la liste modérable des signalements et les transitions d'état des contenus visés.
 */
class SignalementsTable
{
    /**
     * Définit les colonnes, filtres (`statut`, `cible_type`) et actions (`masquer_et_traiter`, `retablir`, `rejeter`).
     */
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('cible_type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'annotation' => 'info',
                        'collection' => 'primary',
                        'lien_court' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('cible_id')
                    ->label('Cible')
                    ->searchable(),
                TextColumn::make('motif')
                    ->label('Motif')
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('user.pseudo')
                    ->label('Auteur')
                    ->placeholder('Visiteur'),
                TextColumn::make('statut')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'en_attente' => 'warning',
                        'traite' => 'success',
                        'rejete' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Signalé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('statut')
                    ->label('Statut')
                    ->options([
                        'en_attente' => 'En attente',
                        'traite' => 'Traité',
                        'rejete' => 'Rejeté',
                    ]),
                SelectFilter::make('cible_type')
                    ->label('Type de cible')
                    ->options([
                        'annotation' => 'Annotation',
                        'collection' => 'Collection',
                        'lien_court' => 'Lien court',
                    ]),
            ])
            ->recordActions([
                Action::make('masquer_et_traiter')
                    ->label('Masquer & Traiter')
                    ->icon('heroicon-o-eye-slash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Signalement $record): void {
                        self::definirMasquageCible($record, true);
                        $record->statut = 'traite';
                        $record->save();

                        Notification::make()
                            ->title('Contenu masqué et signalement traité.')
                            ->success()
                            ->send();
                    }),
                Action::make('retablir')
                    ->label('Rétablir')
                    ->icon('heroicon-o-eye')
                    ->color('success')
                    ->action(function (Signalement $record): void {
                        self::definirMasquageCible($record, false);

                        Notification::make()
                            ->title('Contenu rétabli.')
                            ->success()
                            ->send();
                    }),
                Action::make('rejeter')
                    ->label('Rejeter')
                    ->icon('heroicon-o-x-mark')
                    ->color('gray')
                    ->visible(fn (Signalement $record): bool => $record->statut !== 'rejete')
                    ->action(function (Signalement $record): void {
                        $record->statut = 'rejete';
                        $record->save();

                        Notification::make()
                            ->title('Signalement rejeté.')
                            ->info()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Applique le masquage ou le rétablissement sur la table cible en fonction du type polymorphique (`cible_type`).
     */
    private static function definirMasquageCible(Signalement $record, bool $masque): void
    {
        match ($record->cible_type) {
            'annotation' => Annotation::where('id', $record->cible_id)->update(['masquee' => $masque]),
            'collection' => Collection::where('id', $record->cible_id)->update(['masquee' => $masque]),
            'lien_court' => LienCourt::where('slug', $record->cible_id)
                ->orWhere('id', $record->cible_id)
                ->update(['masque' => $masque]),
            default => null,
        };
    }
}
