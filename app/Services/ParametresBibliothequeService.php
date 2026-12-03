<?php

declare(strict_types=1);

/**
 * Service de gestion dynamique des paramètres de la bibliothèque (story A8 : nom, description, inscriptions ouvertes).
 * Relie la page d'administration Filament aux endpoints publics `/identite`, `/app/infos` et `/app/auth/inscription`.
 * Point clé oral : lecture mise en cache (`Cache::remember`) avec repli automatique sur `config/babel_app.php` si la table est vide.
 */

namespace App\Services;

use App\Models\Bibliotheque;
use App\Models\Parametre;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Stocke et lit les réglages modifiables à chaud par l'administrateur sans redémarrer ni éditer `.env`.
 */
class ParametresBibliothequeService
{
    private const CACHE_KEY = 'babel_parametres_dynamiques';

    /**
     * Retourne le nom public de la bibliothèque (valeur dynamique en base ou repli sur `BABEL_NOM`).
     */
    public function nom(): string
    {
        $valeurs = $this->charger();
        if (array_key_exists('nom', $valeurs) && is_string($valeurs['nom']) && $valeurs['nom'] !== '') {
            return $valeurs['nom'];
        }

        return (string) config('babel_app.nom', 'Ma Bibliothèque de Babel');
    }

    /**
     * Retourne la description publique de la bibliothèque (chaîne vide `""` par défaut, jamais `null` selon le contrat).
     */
    public function description(): string
    {
        $valeurs = $this->charger();
        if (array_key_exists('description', $valeurs)) {
            return (string) ($valeurs['description'] ?? '');
        }

        return (string) (config('babel_app.description') ?? '');
    }

    /**
     * Indique si les inscriptions de nouveaux membres sont ouvertes (contrôle le retour 403 `ERR_REGISTRATION_CLOSED`).
     */
    public function inscriptionsOuvertes(): bool
    {
        $valeurs = $this->charger();
        if (array_key_exists('inscriptions_ouvertes', $valeurs)) {
            return filter_var($valeurs['inscriptions_ouvertes'], FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) config('babel_app.inscriptions_ouvertes', true);
    }

    /**
     * Persiste les nouveaux paramètres en base, synchronise l'entrée locale de `bibliotheques` et invalide le cache.
     */
    public function mettreAJour(string $nom, string $description, bool $inscriptionsOuvertes): void
    {
        Parametre::updateOrCreate(['cle' => 'nom'], ['valeur' => $nom]);
        Parametre::updateOrCreate(['cle' => 'description'], ['valeur' => $description]);
        Parametre::updateOrCreate(['cle' => 'inscriptions_ouvertes'], ['valeur' => $inscriptionsOuvertes ? '1' : '0']);

        // Maintient la cohérence de la fiche locale dans l'annuaire `/app/bibliotheques`
        Bibliotheque::where('est_locale', true)->update([
            'nom' => $nom,
            'description' => $description,
        ]);

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Vide explicitement le cache des paramètres (utile après modification directe ou en test).
     */
    public function oublierCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Charge tous les paramètres en une seule requête SQL mise en cache 10 minutes.
     *
     * @return array<string, ?string>
     */
    private function charger(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function (): array {
            if (! Schema::hasTable('parametres')) {
                return [];
            }

            return Parametre::query()->pluck('valeur', 'cle')->all();
        });
    }
}
