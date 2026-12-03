<?php

declare(strict_types=1);

/**
 * Contrôleur de la Porte application pour la gestion complète des collections d'un membre (`/app/moi/collections`, stories M4, M5).
 * Gère le CRUD des collections ainsi que l'insertion, le réordonnancement atomique et le retrait des pages qu'elles contiennent.
 * Point clé oral : utilise des transactions SQL (`DB::transaction`) pour garantir l'intégrité des positions lors du réordonnancement et de la suppression.
 */

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\CollectionPage;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Expose toutes les opérations de gestion des collections personnelles et de leurs pages ordonnées.
 */
class CollectionAppController extends Controller
{
    /**
     * Liste par lots les collections du membre connecté avec `withCount('pages')` pour éviter les requêtes N+1.
     */
    public function lister(Request $request): JsonResponse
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
        $query = Collection::where('user_id', $user->id)->withCount('pages');

        $total = $query->count();
        $collections = $query->orderByDesc('updated_at')
            ->skip(($lotInt - 1) * $tailleInt)
            ->take($tailleInt)
            ->get();

        $elements = $collections->map(fn (Collection $col) => [
            'id' => (string) $col->id,
            'nom' => $col->nom,
            'description' => $col->description ?? '',
            'est_publique' => (bool) $col->est_publique,
            'masquee' => (bool) $col->masquee,
            'nombre_pages' => (int) $col->pages_count,
            'cree_le' => $col->created_at->toIso8601String(),
            'maj_le' => $col->updated_at->toIso8601String(),
        ])->values();

        return response()->json([
            'lot' => $lotInt,
            'taille' => $tailleInt,
            'total' => $total,
            'elements' => $elements,
        ]);
    }

    /**
     * Crée une nouvelle collection (publique ou privée) en garantissant `description = ""` si vide (`HTTP 201`).
     */
    public function creer(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nom' => ['required', 'string', 'min:1', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'est_publique' => ['required', 'boolean'],
        ]);

        if ($validator->fails()) {
            $erreurs = [];
            foreach ($validator->errors()->messages() as $champ => $messages) {
                foreach ($messages as $msg) {
                    $erreurs[] = [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => $champ,
                        'message' => $msg,
                    ];
                }
            }

            return response()->json(['erreurs' => $erreurs], 422);
        }

        $user = $request->user();
        $col = Collection::create([
            'user_id' => $user->id,
            'nom' => (string) $request->input('nom'),
            'description' => (string) ($request->input('description') ?? ''),
            'est_publique' => (bool) $request->input('est_publique'),
            'masquee' => false,
        ]);

        return response()->json([
            'id' => (string) $col->id,
            'nom' => $col->nom,
            'description' => $col->description ?? '',
            'est_publique' => (bool) $col->est_publique,
            'masquee' => (bool) $col->masquee,
            'nombre_pages' => 0,
            'cree_le' => $col->created_at->toIso8601String(),
            'maj_le' => $col->updated_at->toIso8601String(),
        ], 201);
    }

    /**
     * Affiche le détail complet d'une collection du membre avec l'indicateur `masquee` calculé par page.
     */
    public function afficher(string $id, Request $request, BabelService $babelService): JsonResponse
    {
        $user = $request->user();
        $collection = Collection::where('id', $id)->where('user_id', $user->id)->first();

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

        return response()->json($this->formaterMaCollection($collection, $babelService));
    }

    /**
     * Modifie le nom, la description ou la visibilité (`est_publique`) d'une collection du membre (`PATCH`).
     */
    public function modifier(string $id, Request $request): JsonResponse
    {
        $user = $request->user();
        $col = Collection::where('id', $id)->where('user_id', $user->id)->first();

        if ($col === null) {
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

        $validator = Validator::make($request->all(), [
            'nom' => ['sometimes', 'string', 'min:1', 'max:100'],
            'description' => ['sometimes', 'string', 'max:1000'],
            'est_publique' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            $erreurs = [];
            foreach ($validator->errors()->messages() as $champ => $messages) {
                foreach ($messages as $msg) {
                    $erreurs[] = [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => $champ,
                        'message' => $msg,
                    ];
                }
            }

            return response()->json(['erreurs' => $erreurs], 422);
        }

        if ($request->has('nom')) {
            $col->nom = (string) $request->input('nom');
        }
        if ($request->has('description')) {
            $col->description = (string) $request->input('description');
        }
        if ($request->has('est_publique')) {
            $col->est_publique = (bool) $request->input('est_publique');
        }
        $col->save();

        return response()->json([
            'id' => (string) $col->id,
            'nom' => $col->nom,
            'description' => $col->description ?? '',
            'est_publique' => (bool) $col->est_publique,
            'masquee' => (bool) $col->masquee,
            'nombre_pages' => $col->pages()->count(),
            'cree_le' => $col->created_at->toIso8601String(),
            'maj_le' => $col->updated_at->toIso8601String(),
        ]);
    }

    /**
     * Supprime une collection du membre et ses pages associées par cascade (`HTTP 204`).
     */
    public function supprimer(string $id, Request $request): Response|JsonResponse
    {
        $user = $request->user();
        $col = Collection::where('id', $id)->where('user_id', $user->id)->first();

        if ($col === null) {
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

        $col->delete();

        return response()->noContent();
    }

    /**
     * Insère une page à la fin ou à une position précise en décalant automatiquement les positions suivantes.
     */
    public function ajouterPage(string $id, Request $request, BabelService $babelService): JsonResponse
    {
        $user = $request->user();
        $collection = Collection::where('id', $id)->where('user_id', $user->id)->first();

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

        $adresse = (string) $request->input('adresse');
        $biblio = (string) ($request->input('bibliotheque') ?? config('babel_app.identifiant'));

        if ($biblio === config('babel_app.identifiant')) {
            $babelService->validerAdresse($adresse);
        }

        $count = $collection->pages()->count();
        $positionVoulue = $request->input('position');

        if ($positionVoulue !== null) {
            if (! filter_var($positionVoulue, FILTER_VALIDATE_INT) || (int) $positionVoulue < 1 || (int) $positionVoulue > $count + 1) {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_INVALID_PARAMETER',
                            'champ' => 'position',
                            'message' => 'La position doit être comprise entre 1 et '.($count + 1).'.',
                        ],
                    ],
                ], 422);
            }
            $targetPos = (int) $positionVoulue;
            // Décaler les pages suivantes
            $collection->pages()->where('position', '>=', $targetPos)->increment('position');
        } else {
            $targetPos = $count + 1;
        }

        CollectionPage::create([
            'collection_id' => $collection->id,
            'position' => $targetPos,
            'bibliotheque' => $biblio,
            'adresse' => $adresse,
            'a_convertir' => false,
        ]);

        $collection->touch();

        return response()->json($this->formaterMaCollection($collection, $babelService));
    }

    /**
     * Remplace et réordonne intégralement les pages de la collection dans une transaction SQL (`PUT /pages`).
     * Choix technique : `DB::transaction` assure qu'une erreur en cours de réécriture ne laisse jamais la collection vide ou incohérente.
     */
    public function ordonnerPages(string $id, Request $request, BabelService $babelService): JsonResponse
    {
        $user = $request->user();
        $collection = Collection::where('id', $id)->where('user_id', $user->id)->first();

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

        $pages = $request->input('pages');
        if (! is_array($pages)) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => 'pages',
                        'message' => 'Le champ pages doit être un tableau.',
                    ],
                ],
            ], 422);
        }

        DB::transaction(function () use ($collection, $pages) {
            $collection->pages()->delete();

            $pos = 1;
            foreach ($pages as $p) {
                CollectionPage::create([
                    'collection_id' => $collection->id,
                    'position' => $pos++,
                    'bibliotheque' => $p['bibliotheque'] ?? config('babel_app.identifiant'),
                    'adresse' => $p['adresse'],
                    'a_convertir' => false,
                ]);
            }
        });

        $collection->touch();

        return response()->json($this->formaterMaCollection($collection, $babelService));
    }

    /**
     * Retire une page à sa position donnée et décrémente les positions suivantes dans une transaction SQL pour éviter les trous.
     */
    public function retirerPage(string $id, int $position, Request $request, BabelService $babelService): JsonResponse
    {
        $user = $request->user();
        $collection = Collection::where('id', $id)->where('user_id', $user->id)->first();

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

        $page = $collection->pages()->where('position', $position)->first();
        if ($page === null) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_NOT_FOUND',
                        'champ' => 'position',
                        'message' => 'Aucune page à cette position.',
                    ],
                ],
            ], 404);
        }

        DB::transaction(function () use ($collection, $page, $position) {
            $page->delete();
            $collection->pages()->where('position', '>', $position)->decrement('position');
        });

        $collection->touch();

        return response()->json($this->formaterMaCollection($collection, $babelService));
    }

    /**
     * Formate une collection du membre en marquant chaque page locale contenant un texte banni (`masquee: true`).
     */
    private function formaterMaCollection(Collection $collection, BabelService $babelService): array
    {
        $pages = $collection->pages()->orderBy('position')->get();

        $pagesFormatees = $pages->map(function (CollectionPage $cp) use ($babelService) {
            $masquee = false;
            try {
                if ($cp->bibliotheque === config('babel_app.identifiant')) {
                    $texte = $babelService->lire($cp->adresse);
                    $masquee = $babelService->estBannie($texte);
                }
            } catch (\Throwable) {
                // Erreur de lecture
            }

            return [
                'position' => (int) $cp->position,
                'bibliotheque' => $cp->bibliotheque,
                'adresse' => $cp->adresse,
                'masquee' => $masquee,
                'a_convertir' => (bool) $cp->a_convertir,
            ];
        })->values()->all();

        return [
            'id' => (string) $collection->id,
            'nom' => $collection->nom,
            'description' => $collection->description ?? '',
            'est_publique' => (bool) $collection->est_publique,
            'masquee' => (bool) $collection->masquee,
            'nombre_pages' => count($pagesFormatees),
            'cree_le' => $collection->created_at->toIso8601String(),
            'maj_le' => $collection->updated_at->toIso8601String(),
            'pages' => $pagesFormatees,
        ];
    }
}
