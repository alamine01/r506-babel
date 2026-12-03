<?php

declare(strict_types=1);

namespace App\Http\Controllers\PorteReseau;

use App\Http\Controllers\Controller;
use App\Services\BabelService;
use Babel\Moteur\Erreur\ErreurMoteur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PageReseauController extends Controller
{
    public function lire(string $adresse, BabelService $babelService): JsonResponse
    {
        $texte = $babelService->lire($adresse);

        return response()->json([
            'bibliotheque' => config('babel_app.identifiant'),
            'adresse' => $adresse,
            'texte' => $texte,
        ]);
    }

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
