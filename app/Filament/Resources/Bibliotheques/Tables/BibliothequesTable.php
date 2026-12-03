<?php

declare(strict_types=1);

/**
 * Tableau Filament de supervision des bibliothèques pairs du réseau (story A9).
 * Affiche l'état (`en_ligne`/`hors_ligne`/`inconnu`), les échecs consécutifs, l'empreinte de clé et la date de changement de clé.
 * Point clé oral : interdit la suppression de la bibliothèque locale (`est_locale = true`) afin de préserver l'intégrité de l'annuaire.
 */

namespace App\Filament\Resources\Bibliotheques\Tables;

use App\Models\Bibliotheque;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Configure les colonnes de suivi réseau et les actions d'édition/suppression des pairs.
 */
class BibliothequesTable
{
    /**
     * Trie la bibliothèque locale en premier et colore les badges d'état et d'alerte de changement de clé.
     */
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('est_locale', 'desc')
            ->columns([
                TextColumn::make('identifiant')
                    ->label('Identifiant')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nom')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('url_api')
                    ->label('URL API')
                    ->limit(35)
                    ->placeholder('—'),
                IconColumn::make('est_locale')
                    ->label('Locale')
                    ->boolean(),
                TextColumn::make('etat')
                    ->label('État')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'en_ligne' => 'success',
                        'hors_ligne' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('echecs_consecutifs')
                    ->label('Échecs')
                    ->sortable(),
                TextColumn::make('empreinte_cle')
                    ->label('Empreinte clé')
                    ->limit(16)
                    ->copyable()
                    ->placeholder('—'),
                TextColumn::make('dernier_contact_le')
                    ->label('Dernier contact')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Jamais')
                    ->sortable(),
                TextColumn::make('cle_changee_le')
                    ->label('Clé changée le')
                    ->dateTime('d/m/Y H:i')
                    ->color('danger')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('etat')
                    ->label('État')
                    ->options([
                        'en_ligne' => 'En ligne',
                        'hors_ligne' => 'Hors ligne',
                        'inconnu' => 'Inconnu',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Bibliotheque $record): bool => ! $record->est_locale),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
