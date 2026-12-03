<?php

declare(strict_types=1);

/**
 * Contrôleur de la Porte application gérant le CRUD des annotations d'un membre (`/app/moi/annotations`, story M6).
 * Permet d'attacher des notes privées ou publiques (max 2 000 caractères) à une page locale ou distante.
 * Point clé oral : l'isolation par `user_id` renvoie toujours `404 ERR_NOT_FOUND` (jamais `403`) si un membre tente d'accéder à l'annotation d'un autre.
 */

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Annotation;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

/**
 * Gère la consultation, la création, l'édition et la suppression des annotations du membre connecté.
 */
class AnnotationController extends Controller
{
    /**
     * Liste par lots (1..50) les annotations du membre authentifié, publiques comme privées ou masquées.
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
        $query = Annotation::where('user_id', $user->id);

        $total = $query->count();
        $annotations = $query->orderByDesc('created_at')
            ->skip(($lotInt - 1) * $tailleInt)
            ->take($tailleInt)
            ->get();

        $elements = $annotations->map(fn (Annotation $ann) => [
            'id' => (string) $ann->id,
            'bibliotheque' => $ann->bibliotheque,
            'adresse' => $ann->adresse,
            'contenu' => $ann->contenu,
            'est_publique' => (bool) $ann->est_publique,
            'masquee' => (bool) $ann->masquee,
            'a_convertir' => (bool) $ann->a_convertir,
            'auteur' => [
                'pseudo' => $user->pseudo,
            ],
            'est_a_moi' => true,
            'cree_le' => $ann->created_at->toIso8601String(),
            'maj_le' => $ann->updated_at->toIso8601String(),
        ])->values();

        return response()->json([
            'lot' => $lotInt,
            'taille' => $tailleInt,
            'total' => $total,
            'elements' => $elements,
        ]);
    }

    /**
     * Crée une annotation (`HTTP 201`) après validation du contenu (1..2000 caractères) et de l'adresse locale (F5).
     */
    public function creer(Request $request, BabelService $babelService): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'adresse' => ['required', 'string'],
            'contenu' => ['required', 'string', 'min:1', 'max:2000'],
            'est_publique' => ['required', 'boolean'],
            'bibliotheque' => ['nullable', 'string'],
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

        $adresse = (string) $request->input('adresse');
        $biblio = (string) ($request->input('bibliotheque') ?? config('babel_app.identifiant'));

        if ($biblio === config('babel_app.identifiant')) {
            $babelService->validerAdresse($adresse);
        }

        $user = $request->user();
        $ann = Annotation::create([
            'user_id' => $user->id,
            'bibliotheque' => $biblio,
            'adresse' => $adresse,
            'contenu' => (string) $request->input('contenu'),
            'est_publique' => (bool) $request->input('est_publique'),
            'masquee' => false,
            'a_convertir' => false,
        ]);

        return response()->json([
            'id' => (string) $ann->id,
            'bibliotheque' => $ann->bibliotheque,
            'adresse' => $ann->adresse,
            'contenu' => $ann->contenu,
            'est_publique' => (bool) $ann->est_publique,
            'masquee' => (bool) $ann->masquee,
            'a_convertir' => (bool) $ann->a_convertir,
            'auteur' => [
                'pseudo' => $user->pseudo,
            ],
            'est_a_moi' => true,
            'cree_le' => $ann->created_at->toIso8601String(),
            'maj_le' => $ann->updated_at->toIso8601String(),
        ], 201);
    }

    /**
     * Met à jour le contenu ou la visibilité (`est_publique`) d'une annotation appartenant au membre connecté.
     */
    public function modifier(string $id, Request $request): JsonResponse
    {
        $user = $request->user();
        $ann = Annotation::where('id', $id)->where('user_id', $user->id)->first();

        if ($ann === null) {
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
            'contenu' => ['sometimes', 'string', 'min:1', 'max:2000'],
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

        if ($request->has('contenu')) {
            $ann->contenu = (string) $request->input('contenu');
        }
        if ($request->has('est_publique')) {
            $ann->est_publique = (bool) $request->input('est_publique');
        }
        $ann->save();

        return response()->json([
            'id' => (string) $ann->id,
            'bibliotheque' => $ann->bibliotheque,
            'adresse' => $ann->adresse,
            'contenu' => $ann->contenu,
            'est_publique' => (bool) $ann->est_publique,
            'masquee' => (bool) $ann->masquee,
            'a_convertir' => (bool) $ann->a_convertir,
            'auteur' => [
                'pseudo' => $user->pseudo,
            ],
            'est_a_moi' => true,
            'cree_le' => $ann->created_at->toIso8601String(),
            'maj_le' => $ann->updated_at->toIso8601String(),
        ]);
    }

    /**
     * Supprime définitivement une annotation appartenant au membre connecté (`HTTP 204`).
     */
    public function supprimer(string $id, Request $request): Response|JsonResponse
    {
        $user = $request->user();
        $ann = Annotation::where('id', $id)->where('user_id', $user->id)->first();

        if ($ann === null) {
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

        $ann->delete();

        return response()->noContent();
    }
}
