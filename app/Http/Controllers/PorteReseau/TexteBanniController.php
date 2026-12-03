<?php

declare(strict_types=1);

/**
 * Contrôleur de la Porte réseau partageant les textes bannis locaux (`GET /api/v1/textes-bannis`, stories A6 et B5).
 * Seule route de la porte réseau protégée par un secret partagé (`BABEL_NETWORK_TOKEN`).
 * Point clé oral : compare le jeton Bearer en temps constant via `hash_equals()` pour prévenir les attaques temporelles (timing attacks).
 */

namespace App\Http\Controllers\PorteReseau;

use App\Http\Controllers\Controller;
use App\Models\TexteBanni;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Expose la liste des bannissements locaux aux autres bibliothèques autorisées du réseau.
 */
class TexteBanniController extends Controller
{
    /**
     * Vérifie le jeton réseau Bearer et renvoie uniquement les textes bannis locaux appliqués (`Cache-Control: no-store`).
     * Choix technique : `hash_equals()` garantit une comparaison en temps constant ; on ne redistribue jamais les textes reçus d'autres pairs (`origine = 'locale'`).
     */
    public function lister(Request $request): JsonResponse
    {
        $tokenFourni = $request->bearerToken();
        $tokenAttendu = (string) config('babel_app.network_token');

        // Comparaison en temps constant + en-têtes HTTP de sécurité (`WWW-Authenticate: Bearer`, `Cache-Control: no-store`)
        if ($tokenFourni === null || ! hash_equals($tokenAttendu, $tokenFourni)) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_INVALID_NETWORK_TOKEN',
                        'champ' => null,
                        'message' => 'Cette route est réservée aux bibliothèques du réseau.',
                    ],
                ],
            ], 401, [
                'WWW-Authenticate' => 'Bearer',
                'Cache-Control' => 'no-store',
            ]);
        }

        $bannis = TexteBanni::where('origine', 'locale')
            ->where('statut', 'applique')
            ->orderByDesc('banni_le')
            ->get();

        $elements = $bannis->map(fn (TexteBanni $tb) => [
            'texte' => $tb->texte,
            'empreinte' => $tb->empreinte,
            'motif' => $tb->motif,
            'banni_le' => $tb->banni_le ? $tb->banni_le->toIso8601String() : $tb->created_at->toIso8601String(),
        ])->values();

        return response()->json([
            'elements' => $elements,
        ], 200, [
            'Cache-Control' => 'no-store',
        ]);
    }
}
