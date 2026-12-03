<?php

declare(strict_types=1);

namespace App\Http\Controllers\PorteReseau;

use App\Http\Controllers\Controller;
use App\Models\TexteBanni;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TexteBanniController extends Controller
{
    public function lister(Request $request): JsonResponse
    {
        $tokenFourni = $request->bearerToken();
        $tokenAttendu = (string) config('babel_app.network_token');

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
