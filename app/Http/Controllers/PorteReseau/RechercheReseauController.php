<?php

declare(strict_types=1);

namespace App\Http\Controllers\PorteReseau;

use App\Http\Controllers\Controller;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RechercheReseauController extends Controller
{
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
