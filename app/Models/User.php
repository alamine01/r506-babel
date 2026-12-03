<?php

/**
 * Modèle Eloquent central représentant un membre ou un administrateur de la bibliothèque.
 * Combine l'authentification par jetons Bearer API (`HasApiTokens` de Sanctum) et le contrôle d'accès au back-office (`FilamentUser`).
 * Point clé oral : `canAccessPanel()` restreint `/admin` aux seuls comptes actifs ayant `role === 'admin'`, protégeant l'administration en production.
 */

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Utilisateur de la Bibliothèque de Babel (rôle `membre` ou `admin`, indicateur de suspension `suspendu`).
 */
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'pseudo',
        'name',
        'email',
        'password',
        'role',
        'suspendu',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'suspendu' => 'boolean',
        ];
    }

    /**
     * Contrôle d'accès obligatoire pour Filament : autorise `/admin` uniquement aux administrateurs non suspendus (story A1).
     * Choix technique : sans `FilamentUser`, tout utilisateur authentifié pourrait accéder au panneau en environnement local.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role === 'admin' && ! $this->suspendu;
    }

    /** Marque-pages enregistrés par le membre (stories M2/M3). */
    public function marquePages(): HasMany
    {
        return $this->hasMany(MarquePage::class);
    }

    /** Collections créées par le membre (stories M4/M5). */
    public function collections(): HasMany
    {
        return $this->hasMany(Collection::class);
    }

    /** Annotations rédigées par le membre (story M6). */
    public function annotations(): HasMany
    {
        return $this->hasMany(Annotation::class);
    }

    /** Votes (+1/-1) émis par le membre (story M7). */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /** Liens courts créés par le membre (stories V11/V12). */
    public function liensCourts(): HasMany
    {
        return $this->hasMany(LienCourt::class);
    }

    /** Historique des recherches locales et réseau du membre (story M8). */
    public function recherches(): HasMany
    {
        return $this->hasMany(Recherche::class);
    }

    /** Signalements de modération soumis par le membre (story V17). */
    public function signalements(): HasMany
    {
        return $this->hasMany(Signalement::class);
    }
}
