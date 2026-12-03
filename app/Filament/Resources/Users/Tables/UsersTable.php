<?php

declare(strict_types=1);

/**
 * Définition du tableau Filament des utilisateurs et de ses actions métier (story A2).
 * Permet de filtrer par rôle/statut, suspendre/réactiver un compte et promouvoir un membre en administrateur.
 * Point clé oral : la suspension appelle immédiatement `$record->tokens()->delete()` pour invalider instantanément les sessions API Sanctum en cours.
 */

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/**
 * Configure les colonnes, filtres et actions de modération de la table des utilisateurs.
 */
class UsersTable
{
    /**
     * Construit le tableau Filament avec actions rapides `suspendre`, `reactiver` et `promouvoir_admin`.
     */
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('pseudo')
                    ->label('Pseudo')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('role')
                    ->label('Rôle')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'admin' ? 'warning' : 'info')
                    ->sortable(),
                IconColumn::make('suspendu')
                    ->label('Suspendu')
                    ->boolean()
                    ->trueIcon('heroicon-o-no-symbol')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success'),
                TextColumn::make('created_at')
                    ->label('Inscrit le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Rôle')
                    ->options([
                        'membre' => 'Membre',
                        'admin' => 'Administrateur',
                    ]),
                TernaryFilter::make('suspendu')
                    ->label('Suspendu'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('suspendre')
                    ->label('Suspendre')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => ! $record->suspendu)
                    ->action(function (User $record): void {
                        // Passe le compte en suspendu ET révoque immédiatement tous ses jetons Bearer Sanctum actifs
                        $record->suspendu = true;
                        $record->save();
                        $record->tokens()->delete();

                        Notification::make()
                            ->title("Le compte {$record->pseudo} a été suspendu et ses jetons révoqués.")
                            ->warning()
                            ->send();
                    }),
                Action::make('reactiver')
                    ->label('Réactiver')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (User $record): bool => (bool) $record->suspendu)
                    ->action(function (User $record): void {
                        $record->suspendu = false;
                        $record->save();

                        Notification::make()
                            ->title("Le compte {$record->pseudo} a été réactivé.")
                            ->success()
                            ->send();
                    }),
                Action::make('promouvoir_admin')
                    ->label('Promouvoir admin')
                    ->icon('heroicon-o-shield-check')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => $record->role !== 'admin')
                    ->action(function (User $record): void {
                        $record->role = 'admin';
                        $record->save();

                        Notification::make()
                            ->title("{$record->pseudo} est désormais administrateur.")
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
