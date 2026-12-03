<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PorteReseau\CollectionReseauController;
use App\Http\Controllers\PorteReseau\PagePopulaireReseauController;
use App\Models\Bibliotheque;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BibliothequeController extends Controller
{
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
