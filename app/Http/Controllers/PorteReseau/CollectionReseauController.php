<?php

declare(strict_types=1);

namespace App\Http\Controllers\PorteReseau;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CollectionReseauController extends Controller
{
    public function lister(Request $request, BabelService $babelService): JsonResponse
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

        $query = Collection::where('est_publique', true)
            ->where('masquee', false)
            ->with(['pages']);

        $total = $query->count();
        $collections = $query->orderByDesc('updated_at')
            ->skip(($lotInt - 1) * $tailleInt)
            ->take($tailleInt)
            ->get();

        $elements = $collections->map(function (Collection $col) use ($babelService) {
            $pagesVisibles = $col->pages->filter(function ($p) use ($babelService) {
                try {
                    $texte = $babelService->lire($p->adresse);

                    return ! $babelService->estBannie($texte);
                } catch (\Throwable) {
                    return true;
                }
            });

            return [
                'id' => (string) $col->id,
                'nom' => $col->nom,
                'description' => $col->description ?? '',
                'nombre_pages' => $pagesVisibles->count(),
                'maj_le' => $col->updated_at->toIso8601String(),
            ];
        })->values();

        return response()->json([
            'lot' => $lotInt,
            'taille' => $tailleInt,
            'total' => $total,
            'elements' => $elements,
        ]);
    }

    public function afficher(string $id, BabelService $babelService): JsonResponse
    {
        $collection = Collection::where('id', $id)
            ->where('est_publique', true)
            ->where('masquee', false)
            ->with(['pages'])
            ->first();

        if ($collection === null) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_NOT_FOUND',
                        'champ' => 'id',
                        'message' => 'Cette ressource n\'existe pas ou n\'est pas visible.',
                    ],
                ],
            ], 404);
        }

        $pagesVisibles = $collection->pages->filter(function ($p) use ($babelService) {
            try {
                $texte = $babelService->lire($p->adresse);

                return ! $babelService->estBannie($texte);
            } catch (\Throwable) {
                return true;
            }
        })->values();

        $pagesFormatees = $pagesVisibles->map(fn ($p) => [
            'position' => (int) $p->position,
            'bibliotheque' => $p->bibliotheque,
            'adresse' => $p->adresse,
        ])->values();

        return response()->json([
            'id' => (string) $collection->id,
            'nom' => $collection->nom,
            'description' => $collection->description ?? '',
            'nombre_pages' => $pagesFormatees->count(),
            'maj_le' => $collection->updated_at->toIso8601String(),
            'pages' => $pagesFormatees,
        ]);
    }
}
