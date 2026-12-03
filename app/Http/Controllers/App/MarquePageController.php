<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\MarquePage;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class MarquePageController extends Controller
{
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
        $query = MarquePage::where('user_id', $user->id);

        $total = $query->count();
        $mps = $query->orderByDesc('created_at')
            ->skip(($lotInt - 1) * $tailleInt)
            ->take($tailleInt)
            ->get();

        $elements = $mps->map(fn (MarquePage $mp) => [
            'id' => (string) $mp->id,
            'bibliotheque' => $mp->bibliotheque,
            'adresse' => $mp->adresse,
            'titre' => $mp->titre,
            'a_convertir' => (bool) $mp->a_convertir,
            'cree_le' => $mp->created_at->toIso8601String(),
        ])->values();

        return response()->json([
            'lot' => $lotInt,
            'taille' => $tailleInt,
            'total' => $total,
            'elements' => $elements,
        ]);
    }

    public function creer(Request $request, BabelService $babelService): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'bibliotheque' => ['required', 'string'],
            'adresse' => ['required', 'string'],
            'titre' => ['nullable', 'string', 'max:100'],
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

        $biblio = (string) $request->input('bibliotheque');
        $adresse = (string) $request->input('adresse');
        $titre = $request->input('titre');

        if ($biblio === config('babel_app.identifiant')) {
            $babelService->validerAdresse($adresse);
        }

        $user = $request->user();

        $existe = MarquePage::where('user_id', $user->id)
            ->where('bibliotheque', $biblio)
            ->where('adresse', $adresse)
            ->exists();

        if ($existe) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_ALREADY_EXISTS',
                        'champ' => 'adresse',
                        'message' => 'Cette page est déjà dans vos marque-pages.',
                    ],
                ],
            ], 409);
        }

        $posDeuxPoints = strrpos($adresse, ':');
        $empreinteLivre = $posDeuxPoints !== false ? substr($adresse, 0, $posDeuxPoints) : $adresse;

        $mp = MarquePage::create([
            'user_id' => $user->id,
            'bibliotheque' => $biblio,
            'adresse' => $adresse,
            'empreinte_livre' => $empreinteLivre,
            'titre' => $titre,
            'a_convertir' => false,
        ]);

        return response()->json([
            'id' => (string) $mp->id,
            'bibliotheque' => $mp->bibliotheque,
            'adresse' => $mp->adresse,
            'titre' => $mp->titre,
            'a_convertir' => false,
            'cree_le' => $mp->created_at->toIso8601String(),
        ], 201);
    }

    public function modifier(string $id, Request $request): JsonResponse
    {
        $user = $request->user();
        $mp = MarquePage::where('id', $id)->where('user_id', $user->id)->first();

        if ($mp === null) {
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
            'titre' => ['nullable', 'string', 'max:100'],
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

        $mp->titre = $request->input('titre');
        $mp->save();

        return response()->json([
            'id' => (string) $mp->id,
            'bibliotheque' => $mp->bibliotheque,
            'adresse' => $mp->adresse,
            'titre' => $mp->titre,
            'a_convertir' => (bool) $mp->a_convertir,
            'cree_le' => $mp->created_at->toIso8601String(),
        ]);
    }

    public function supprimer(string $id, Request $request): Response|JsonResponse
    {
        $user = $request->user();
        $mp = MarquePage::where('id', $id)->where('user_id', $user->id)->first();

        if ($mp === null) {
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

        $mp->delete();

        return response()->noContent();
    }
}
