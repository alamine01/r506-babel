<?php

declare(strict_types=1);

/**
 * Contrôleur de la Porte réseau pour la recherche distante (`POST /api/v1/recherches`, story B2).
 * Appelé par les bibliothèques pairs lors d'une recherche fédérée sur tout le réseau.
 * Point clé oral : applique toujours la normalisation F3 côté serveur avant d'appeler le moteur, même si la requête provient d'un pair.
 */

namespace App\Http\Controllers\PorteReseau;

use App\Http\Controllers\Controller;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Traite les demandes de recherche envoyées par d'autres bibliothèques du réseau.
 */
class RechercheReseauController extends Controller
{
    /**
     * Valide le mode, normalise le texte (F3), vérifie la longueur (3 200 caractères max ou exact en mode `page`) puis calcule l'adresse (F2).
     * Choix technique : valide explicitement avant le moteur pour garantir les codes contractuels (`ERR_UNKNOWN_MODE`, `ERR_EMPTY_QUERY`, `ERR_INVALID_PAGE_LENGTH`, `ERR_TEXT_TOO_LONG`).
     */
    public function chercher(Request $request, BabelService $babelService): JsonResponse
    {
        $mode = $request->input('mode');
        if (! is_string($mode) || ! in_array($mode, ['exact', 'bruit', 'page'], true)) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_UNKNOWN_MODE',
                        'champ' => 'mode',
                        'message' => 'Le mode doit être exact, bruit ou page.',
                    ],
                ],
            ], 422);
        }

        if (! $request->has('texte') || $request->input('texte') === null || $request->input('texte') === '') {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_EMPTY_QUERY',
                        'champ' => 'texte',
                        'message' => 'Le texte recherché est vide.',
                    ],
                ],
            ], 422);
        }

        $brut = (string) $request->input('texte');
        $texteNormalise = $babelService->normaliser($brut, $mode);

        if ($texteNormalise === '') {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_EMPTY_QUERY',
                        'champ' => 'texte',
                        'message' => 'Le texte recherché est vide.',
                    ],
                ],
            ], 422);
        }

        $longueur = mb_strlen($texteNormalise, 'UTF-8');
        if ($mode === 'page') {
            if ($longueur !== 3200) {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_INVALID_PAGE_LENGTH',
                            'champ' => 'texte',
                            'message' => 'En mode page, le texte doit faire exactement 3 200 caractères.',
                        ],
                    ],
                ], 422);
            }
        } elseif ($longueur > 3200) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_TEXT_TOO_LONG',
                        'champ' => 'texte',
                        'message' => 'Le texte recherché dépasse 3 200 caractères.',
                    ],
                ],
            ], 422);
        }

        $adresse = $babelService->chercher($texteNormalise, $mode);

        return response()->json([
            'bibliotheque' => config('babel_app.identifiant'),
            'texte_normalise' => $texteNormalise,
            'mode' => $mode,
            'adresse' => $adresse,
        ]);
    }
}
