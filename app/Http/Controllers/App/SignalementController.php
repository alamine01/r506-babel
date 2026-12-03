<?php

declare(strict_types=1);

/**
 * Contrôleur de la Porte application pour le signalement de contenus publics (`/app/signalements` et `/app/moi/signalements`, stories V17, V18).
 * Alimente la file de modération traitée par les administrateurs dans le back-office Filament (`SignalementResource`, story A4).
 * Point clé oral : route publique ouverte aux visiteurs (`user_id = null`) comme aux membres, avec vérification d'existence de la cible (`404` sinon).
 */

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Annotation;
use App\Models\Collection;
use App\Models\LienCourt;
use App\Models\Signalement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Enregistre les signalements (annotation, collection ou lien court) et permet aux membres de suivre leur statut.
 */
class SignalementController extends Controller
{
    /**
     * Enregistre un signalement au statut `en_attente` (`HTTP 201`) après contrôle du type de cible et de son existence en base.
     * Choix technique : pour `lien_court`, accepte indifféremment le `slug` ou l'`id` afin de rester tolérant vis-à-vis des clients.
     */
    public function creer(Request $request): JsonResponse
    {
        $cible = $request->input('cible');
        if (! is_array($cible) || ! isset($cible['type'], $cible['id'])) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => 'cible',
                        'message' => 'Le champ cible doit contenir type et id.',
                    ],
                ],
            ], 422);
        }

        $type = (string) $cible['type'];
        $id = (string) $cible['id'];

        if (! in_array($type, ['annotation', 'collection', 'lien_court'], true)) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => 'cible.type',
                        'message' => 'Le type de cible doit être annotation, collection ou lien_court.',
                    ],
                ],
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'motif' => ['required', 'string', 'min:1', 'max:500'],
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

        // Vérifier l'existence de la cible
        $existe = match ($type) {
            'annotation' => Annotation::where('id', $id)->exists(),
            'collection' => Collection::where('id', $id)->exists(),
            'lien_court' => LienCourt::where('slug', $id)->orWhere('id', $id)->exists(),
        };

        if (! $existe) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_NOT_FOUND',
                        'champ' => 'cible.id',
                        'message' => 'Cette ressource n\'existe pas ou n\'est pas visible.',
                    ],
                ],
            ], 404);
        }

        $user = auth('sanctum')->user();
        $sig = Signalement::create([
            'user_id' => $user?->id,
            'cible_type' => $type,
            'cible_id' => $id,
            'motif' => (string) $request->input('motif'),
            'statut' => 'en_attente',
        ]);

        return response()->json([
            'id' => (string) $sig->id,
            'cible' => [
                'type' => $sig->cible_type,
                'id' => $sig->cible_id,
            ],
            'motif' => $sig->motif,
            'statut' => $sig->statut,
            'cree_le' => $sig->created_at->toIso8601String(),
        ], 201);
    }

    /**
     * Liste par lots l'historique des signalements déposés par le membre connecté et leur état de traitement.
     */
    public function listerMesSignalements(Request $request): JsonResponse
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
        $query = Signalement::where('user_id', $user->id);

        $total = $query->count();
        $signalements = $query->orderByDesc('created_at')
            ->skip(($lotInt - 1) * $tailleInt)
            ->take($tailleInt)
            ->get();

        $elements = $signalements->map(fn (Signalement $s) => [
            'id' => (string) $s->id,
            'cible' => [
                'type' => $s->cible_type,
                'id' => $s->cible_id,
            ],
            'motif' => $s->motif,
            'statut' => $s->statut,
            'cree_le' => $s->created_at->toIso8601String(),
        ])->values();

        return response()->json([
            'lot' => $lotInt,
            'taille' => $tailleInt,
            'total' => $total,
            'elements' => $elements,
        ]);
    }
}
