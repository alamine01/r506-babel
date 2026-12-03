<?php

declare(strict_types=1);

/**
 * Contrôleur de la Porte application exposant l'historique des votes du membre connecté (`GET /api/v1/app/moi/votes`, story M7).
 * Complète les endpoints `PUT`/`DELETE /app/pages/{adresse}/vote` situés dans `PageAppController`.
 * Point clé oral : applique la pagination contractuelle (`lot >= 1`, `taille 1..50`) et renvoie uniquement les votes du membre authentifié.
 */

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Vote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Permet à un membre de consulter la liste paginée de ses votes (+1 / -1).
 */
class VoteController extends Controller
{
    /**
     * Retourne un lot paginé des votes émis par le membre connecté, classés du plus récent au plus ancien.
     */
    public function listerMesVotes(Request $request): JsonResponse
    {
        $lot = $request->query('lot', 1);
        $taille = $request->query('taille', 20);

        if (! filter_var($lot, FILTER_VALIDATE_INT) || (int) $lot < 1) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => 'lot',
                        'message' => 'Le numéro du lot doit être un entier supérieur ou égal à 1.',
                    ],
                ],
            ], 422);
        }

        if (! filter_var($taille, FILTER_VALIDATE_INT) || (int) $taille < 1 || (int) $taille > 50) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => 'taille',
                        'message' => 'La taille doit être comprise entre 1 et 50.',
                    ],
                ],
            ], 422);
        }

        $lotInt = (int) $lot;
        $tailleInt = (int) $taille;

        $user = $request->user();
        $query = Vote::where('user_id', $user->id);

        $total = $query->count();
        $votes = $query->orderByDesc('created_at')
            ->skip(($lotInt - 1) * $tailleInt)
            ->take($tailleInt)
            ->get();

        $elements = $votes->map(fn (Vote $v) => [
            'bibliotheque' => $v->bibliotheque,
            'adresse' => $v->adresse,
            'valeur' => (int) $v->valeur,
            'cree_le' => $v->created_at->toIso8601String(),
        ])->values();

        return response()->json([
            'lot' => $lotInt,
            'taille' => $tailleInt,
            'total' => $total,
            'elements' => $elements,
        ]);
    }
}
