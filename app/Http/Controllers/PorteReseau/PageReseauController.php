<?php

declare(strict_types=1);

/**
 * Contrôleur de la Porte réseau pour la lecture de pages (`GET /api/v1/pages/{adresse}` et `POST /api/v1/lectures`, story B1).
 * Permet aux autres bibliothèques de lire une page unitaire ou un lot jusqu'à 50 pages (utilisé notamment pour la conversion d'import M12).
 * Point clé oral : en lecture par lot, une adresse invalide ne fait pas échouer tout le lot mais remplit le champ `erreurs` de son entrée.
 */

namespace App\Http\Controllers\PorteReseau;

use App\Http\Controllers\Controller;
use App\Services\BabelService;
use Babel\Moteur\Erreur\ErreurMoteur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Gère la lecture directe et par lots de pages pour les pairs du réseau.
 */
class PageReseauController extends Controller
{
    /**
     * Lit le texte exact de 3 200 caractères d'une page locale via le moteur (F1).
     * Choix technique : ne capture pas `ErreurMoteur` afin que le gestionnaire central (`bootstrap/app.php`) renvoie 404 ou 422 selon le code.
     */
    public function lire(string $adresse, BabelService $babelService): JsonResponse
    {
        $texte = $babelService->lire($adresse);

        return response()->json([
            'bibliotheque' => config('babel_app.identifiant'),
            'adresse' => $adresse,
            'texte' => $texte,
        ]);
    }

    /**
     * Lit un lot de 1 à 50 adresses en une seule requête HTTP (`POST /api/v1/lectures`).
     * Choix technique : capture `ErreurMoteur` individuellement par adresse pour permettre des réponses partielles sans interrompre un import.
     */
    public function lectures(Request $request, BabelService $babelService): JsonResponse
    {
        $adresses = $request->input('adresses');

        if (! is_array($adresses) || count($adresses) < 1 || count($adresses) > 50) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => 'adresses',
                        'message' => 'Le champ adresses doit contenir entre 1 et 50 adresses.',
                    ],
                ],
            ], 422);
        }

        $elements = [];
        foreach ($adresses as $adresse) {
            if (! is_string($adresse)) {
                $adresseStr = (string) $adresse;
            } else {
                $adresseStr = $adresse;
            }

            try {
                $texte = $babelService->lire($adresseStr);
                $elements[] = [
                    'adresse' => $adresseStr,
                    'texte' => $texte,
                    'erreurs' => null,
                ];
            } catch (ErreurMoteur $e) {
                $elements[] = [
                    'adresse' => $adresseStr,
                    'texte' => null,
                    'erreurs' => $e->versTableau(),
                ];
            }
        }

        return response()->json([
            'bibliotheque' => config('babel_app.identifiant'),
            'elements' => $elements,
        ]);
    }
}
