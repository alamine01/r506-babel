<?php

declare(strict_types=1);

/**
 * Tableau Filament des textes bannis avec actions d'arbitrage `Appliquer` et `Rejeter` (stories A6 et A7).
 * Permet de filtrer les entrées par origine (`locale` vs `pair`) et par statut (`en_attente`, `applique`, `rejete`).
 * Point clé oral : les textes importés d'un pair ne sont jamais appliqués automatiquement sans validation explicite de l'administrateur local.
 */

namespace App\Filament\Resources\TexteBannis\Tables;

use App\Models\TexteBanni;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Configure l'affichage et les actions de validation des textes bannis dans Filament.
 */
class TexteBannisTable
{
    /**
     * Déclare les colonnes (dont empreinte SHA-256 copiable), filtres et actions d'arbitrage.
     */
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('texte')
                    ->label('Texte normalisé')
                    ->searchable()
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('empreinte')
                    ->label('Empreinte SHA-256')
                    ->limit(16)
                    ->copyable(),
                TextColumn::make('motif')
                    ->label('Motif')
                    ->limit(40)
                    ->placeholder('—'),
                TextColumn::make('origine')
                    ->label('Origine')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'locale' ? 'primary' : 'info'),
                TextColumn::make('statut')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'applique' => 'danger',
                        'en_attente' => 'warning',
                        'rejete' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('banni_le')
                    ->label('Banni le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('origine')
                    ->label('Origine')
                    ->options([
                        'locale' => 'Locale',
                        'pair' => 'Pair du réseau',
                    ]),
                SelectFilter::make('statut')
                    ->label('Statut')
                    ->options([
                        'en_attente' => 'En attente',
                        'applique' => 'Appliqué',
                        'rejete' => 'Rejeté',
                    ]),
            ])
            ->recordActions([
                Action::make('appliquer')
                    ->label('Appliquer')
                    ->icon('heroicon-o-check')
                    ->color('danger')
                    ->visible(fn (TexteBanni $record): bool => $record->statut !== 'applique')
                    ->action(function (TexteBanni $record): void {
                        $record->statut = 'applique';
                        $record->banni_le = $record->banni_le ?? now();
                        $record->save();

                        Notification::make()
                            ->title('Texte banni appliqué.')
                            ->success()
                            ->send();
                    }),
                Action::make('rejeter')
                    ->label('Rejeter')
                    ->icon('heroicon-o-x-mark')
                    ->color('gray')
                    ->visible(fn (TexteBanni $record): bool => $record->statut !== 'rejete')
                    ->action(function (TexteBanni $record): void {
                        $record->statut = 'rejete';
                        $record->save();

                        Notification::make()
                            ->title('Texte banni rejeté.')
                            ->info()
                            ->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
