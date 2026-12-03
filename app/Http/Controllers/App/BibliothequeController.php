<?php

declare(strict_types=1);

/**
 * Contrôleur de la Porte application pour la découverte des bibliothèques du réseau (`/api/v1/app/bibliotheques/*`, stories V13, V21, A9).
 * Sert l'annuaire des bibliothèques (locale en tête puis pairs) ainsi que leurs collections publiques et pages populaires.
 * Point clé oral : renvoie `404 ERR_UNKNOWN_LIBRARY` pour tout identifiant absent de l'annuaire et réutilise les contrôleurs de la porte réseau.
 */

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PorteReseau\CollectionReseauController;
use App\Http\Controllers\PorteReseau\PagePopulaireReseauController;
use App\Models\Bibliotheque;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Expose au front-end l'état du réseau et le contenu public des bibliothèques connues.
 */
class BibliothequeController extends Controller
{
    /**
     * Liste toutes les bibliothèques du réseau (la locale toujours en premier et toujours `en_ligne`, suivie des pairs par ordre alphabétique).
     */
    public function lister(): JsonResponse
    {
        $biblios = Bibliotheque::orderByDesc('est_locale')
            ->orderBy('identifiant')
            ->get();

        $elements = $biblios->map(fn (Bibliotheque $b) => [
            'identifiant' => $b->identifiant,
            'nom' => $b->nom,
            'description' => $b->description ?? '',
            'est_locale' => (bool) $b->est_locale,
            'etat' => $b->est_locale ? 'en_ligne' : $b->etat,
            'dernier_contact_le' => $b->dernier_contact_le ? $b->dernier_contact_le->toIso8601String() : null,
            'cle_changee_le' => $b->cle_changee_le ? $b->cle_changee_le->toIso8601String() : null,
            'application_web' => $b->application_web,
        ])->values();

        return response()->json([
            'elements' => $elements,
        ]);
    }

    /**
     * Liste les collections publiques d'une bibliothèque identifiée (`404 ERR_UNKNOWN_LIBRARY` si inconnue).
     */
    public function collections(string $identifiant, Request $request, BabelService $babelService): JsonResponse
    {
        if ($identifiant !== config('babel_app.identifiant')) {
            $exists = Bibliotheque::where('identifiant', $identifiant)->exists();
            if (! $exists) {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_UNKNOWN_LIBRARY',
                            'champ' => 'identifiant',
                            'message' => 'Cette bibliothèque ne fait pas partie du réseau.',
                        ],
                    ],
                ], 404);
            }
        }

        return app(CollectionReseauController::class)->lister($request, $babelService);
    }

    /**
     * Affiche le détail d'une collection publique pour la bibliothèque demandée.
     */
    public function afficherCollection(string $identifiant, string $id, BabelService $babelService): JsonResponse
    {
        if ($identifiant !== config('babel_app.identifiant')) {
            $exists = Bibliotheque::where('identifiant', $identifiant)->exists();
            if (! $exists) {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_UNKNOWN_LIBRARY',
                            'champ' => 'identifiant',
                            'message' => 'Cette bibliothèque ne fait pas partie du réseau.',
                        ],
                    ],
                ], 404);
            }
        }

        return app(CollectionReseauController::class)->afficher($id, $babelService);
    }

    /**
     * Retourne le classement des pages populaires pour la bibliothèque demandée.
     */
    public function pagesPopulaires(string $identifiant, Request $request, BabelService $babelService): JsonResponse
    {
        if ($identifiant !== config('babel_app.identifiant')) {
            $exists = Bibliotheque::where('identifiant', $identifiant)->exists();
            if (! $exists) {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_UNKNOWN_LIBRARY',
                            'champ' => 'identifiant',
                            'message' => 'Cette bibliothèque ne fait pas partie du réseau.',
                        ],
                    ],
                ], 404);
            }
        }

        return app(PagePopulaireReseauController::class)->lister($request, $babelService);
    }
}
