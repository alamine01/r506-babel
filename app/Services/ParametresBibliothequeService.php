<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Bibliotheque;
use App\Models\Parametre;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class ParametresBibliothequeService
{
    private const CACHE_KEY = 'babel_parametres_dynamiques';

    public function nom(): string
    {
        $valeurs = $this->charger();
        if (array_key_exists('nom', $valeurs) && is_string($valeurs['nom']) && $valeurs['nom'] !== '') {
            return $valeurs['nom'];
        }

        return (string) config('babel_app.nom', 'Ma Bibliothèque de Babel');
    }

    public function description(): string
    {
        $valeurs = $this->charger();
        if (array_key_exists('description', $valeurs)) {
            return (string) ($valeurs['description'] ?? '');
        }

        return (string) (config('babel_app.description') ?? '');
    }

    public function inscriptionsOuvertes(): bool
    {
        $valeurs = $this->charger();
        if (array_key_exists('inscriptions_ouvertes', $valeurs)) {
            return filter_var($valeurs['inscriptions_ouvertes'], FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) config('babel_app.inscriptions_ouvertes', true);
    }

    public function mettreAJour(string $nom, string $description, bool $inscriptionsOuvertes): void
    {
        Parametre::updateOrCreate(['cle' => 'nom'], ['valeur' => $nom]);
        Parametre::updateOrCreate(['cle' => 'description'], ['valeur' => $description]);
        Parametre::updateOrCreate(['cle' => 'inscriptions_ouvertes'], ['valeur' => $inscriptionsOuvertes ? '1' : '0']);

        Bibliotheque::where('est_locale', true)->update([
            'nom' => $nom,
            'description' => $description,
        ]);

        Cache::forget(self::CACHE_KEY);
    }

    public function oublierCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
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
