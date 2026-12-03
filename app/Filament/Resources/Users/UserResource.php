<?php

declare(strict_types=1);

/**
 * Ressource Filament de gestion des comptes utilisateurs (`/admin/users`, story A2).
 * Centralise la liste, la création, la promotion administrateur et la suspension/réactivation des membres.
 * Point clé oral : découplée en `UserForm` (schéma) et `UsersTable` (tableau + actions métier) selon l'architecture modulaire Filament v5.
 */

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

/**
 * Ressource d'administration pour le modèle `User`.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Utilisateurs';

    protected static ?string $modelLabel = 'utilisateur';

    protected static ?string $pluralModelLabel = 'utilisateurs';

    protected static ?int $navigationSort = 1;

    /** Configure le formulaire de création/édition via `UserForm`. */
    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    /** Configure le tableau et ses actions (Suspendre, Réactiver, Promouvoir) via `UsersTable`. */
    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    /** Aucune relation imbriquée requise sur cette ressource. */
    public static function getRelations(): array
    {
        return [];
    }

    /** Déclare les pages CRUD Filament (index, create, edit). */
    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
