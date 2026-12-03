<?php

declare(strict_types=1);

/**
 * Contrôleur de la Porte application pour la création, la résolution et la gestion des liens courts (`/app/liens-courts`, stories V11, V12).
 * Permet de partager une page (avec passage optionnel à surligner), un livre entier ou une collection via un slug court de 7 caractères.
 * Point clé oral : vérifie que le `passage` existe réellement dans la page (`422` sinon) et renvoie `410 ERR_SHORT_LINK_EXPIRED` lorsqu'un lien visiteur a expiré.
 */

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\LienCourt;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Gère les liens courts publics (création/résolution) et privés (liste et suppression par le membre).
 */
class LienCourtController extends Controller
{
    /**
     * Crée un lien court vers une adresse (page ou livre) ou une collection (`HTTP 201`, story V11).
     * Choix technique : impose une expiration automatique pour les visiteurs (sans compte) et vérifie l'appartenance exacte du `passage` dans la page locale.
     */
    public function creer(Request $request, BabelService $babelService): JsonResponse
    {
        $cible = $request->input('cible');
        if (! is_array($cible) || ! isset($cible['type']) || ! in_array($cible['type'], ['adresse', 'collection'], true)) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => 'cible',
                        'message' => 'La cible doit être de type adresse ou collection.',
                    ],
                ],
            ], 422);
        }

        $user = auth('sanctum')->user();
        $passage = $request->input('passage');
        if ($passage !== null && ! is_string($passage)) {
            $passage = (string) $passage;
        }

        $typeCible = $cible['type'];
        $bibliotheque = null;
        $adresse = null;
        $niveau = null;
        $collectionId = null;

        if ($typeCible === 'adresse') {
            $bibliotheque = isset($cible['bibliotheque']) && is_string($cible['bibliotheque']) && $cible['bibliotheque'] !== ''
                ? $cible['bibliotheque']
                : (string) config('babel_app.identifiant');

            if (! isset($cible['adresse']) || ! is_string($cible['adresse']) || $cible['adresse'] === '') {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_INVALID_PARAMETER',
                            'champ' => 'cible.adresse',
                            'message' => 'L\'adresse de la cible est obligatoire.',
                        ],
                    ],
                ], 422);
            }

            $adresse = $cible['adresse'];
            if (isset($cible['niveau'])) {
                if (! in_array($cible['niveau'], ['page', 'livre'], true)) {
                    return response()->json([
                        'erreurs' => [
                            [
                                'code' => 'ERR_INVALID_PARAMETER',
                                'champ' => 'cible.niveau',
                                'message' => 'Le niveau de la cible doit être page ou livre.',
                            ],
                        ],
                    ], 422);
                }
                $niveau = (string) $cible['niveau'];
            } else {
                $niveau = str_contains($adresse, ':') ? 'page' : 'livre';
            }

            if ($passage !== null && $niveau !== 'page') {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_INVALID_PARAMETER',
                            'champ' => 'passage',
                            'message' => 'Un passage ne peut être précisé que pour une page.',
                        ],
                    ],
                ], 422);
            }

            // Valide l'adresse via le moteur si elle est locale, et contrôle que `passage` figure bien tel quel dans les 3 200 caractères
            if ($bibliotheque === config('babel_app.identifiant')) {
                $adresseAValider = $niveau === 'livre' ? $adresse.':1' : $adresse;
                $textePage = $babelService->lire($adresseAValider);

                if ($passage !== null) {
                    if ($passage === '' || mb_strlen($passage, 'UTF-8') > 3200 || ! str_contains($textePage, $passage)) {
                        return response()->json([
                            'erreurs' => [
                                [
                                    'code' => 'ERR_INVALID_PARAMETER',
                                    'champ' => 'passage',
                                    'message' => 'Le passage indiqué ne figure pas dans la page.',
                                ],
                            ],
                        ], 422);
                    }
                }
            }
        } else {
            if ($passage !== null) {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_INVALID_PARAMETER',
                            'champ' => 'passage',
                            'message' => 'Un passage ne peut être précisé que pour une page.',
                        ],
                    ],
                ], 422);
            }

            // Collection
            if (! isset($cible['id'])) {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_INVALID_PARAMETER',
                            'champ' => 'cible.id',
                            'message' => 'L\'identifiant de la collection est obligatoire.',
                        ],
                    ],
                ], 422);
            }
            $col = Collection::where('id', $cible['id'])->where('masquee', false)->first();
            if ($col === null) {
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
            $collectionId = $col->id;
        }

        $slug = Str::lower(Str::random(7));
        while (LienCourt::where('slug', $slug)->exists()) {
            $slug = Str::lower(Str::random(7));
        }

        $expireLe = $user !== null
            ? null
            : now()->addDays((int) config('babel_app.duree_lien_visiteur_jours', 1));

        $lien = LienCourt::create([
            'slug' => $slug,
            'user_id' => $user?->id,
            'type_cible' => $typeCible,
            'bibliotheque' => $bibliotheque,
            'adresse' => $adresse,
            'niveau' => $niveau,
            'collection_id' => $collectionId,
            'passage' => $passage,
            'visites' => 0,
            'masque' => false,
            'expire_le' => $expireLe,
        ]);

        return response()->json($this->formaterLienCourt($lien), 201);
    }

    /**
     * Résout un slug court, incrémente son compteur de visites et renvoie la cible à ouvrir (`GET /app/liens-courts/{slug}`, story V12).
     * Choix technique : renvoie `404` si inconnu/masqué, `410 Gone` si expiré, et filtre les pages bannies lorsqu'il s'agit d'une collection.
     */
    public function ouvrir(string $slug, BabelService $babelService): JsonResponse
    {
        $lien = LienCourt::where('slug', $slug)->first();

        if ($lien === null || $lien->masque) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_NOT_FOUND',
                        'champ' => 'slug',
                        'message' => 'Cette ressource n\'existe pas ou n\'est pas visible.',
                    ],
                ],
            ], 404);
        }

        if ($lien->expire_le !== null && $lien->expire_le->isPast()) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_SHORT_LINK_EXPIRED',
                        'champ' => 'slug',
                        'message' => 'Ce lien a expiré.',
                    ],
                ],
            ], 410);
        }

        $lien->increment('visites');

        if ($lien->type_cible === 'adresse') {
            $adresseAValider = $lien->niveau === 'livre' ? $lien->adresse.':1' : $lien->adresse;
            $cible = [
                'type' => 'adresse',
                'bibliotheque' => $lien->bibliotheque,
                'adresse' => $lien->adresse,
                'niveau' => $lien->niveau,
                'adresse_a_ouvrir' => $adresseAValider,
            ];
        } else {
            $col = Collection::where('id', $lien->collection_id)->with(['pages'])->first();
            if ($col === null || $col->masquee) {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_NOT_FOUND',
                            'champ' => 'slug',
                            'message' => 'Cette ressource n\'existe pas ou n\'est pas visible.',
                        ],
                    ],
                ], 404);
            }

            $pagesVisibles = $col->pages->filter(function ($p) use ($babelService) {
                try {
                    $texte = $babelService->lire($p->adresse);

                    return ! $babelService->estBannie($texte);
                } catch (\Throwable) {
                    return true;
                }
            })->values();

            $cible = [
                'type' => 'collection',
                'collection' => [
                    'id' => (string) $col->id,
                    'nom' => $col->nom,
                    'description' => $col->description ?? '',
                    'nombre_pages' => $pagesVisibles->count(),
                    'maj_le' => $col->updated_at->toIso8601String(),
                    'pages' => $pagesVisibles->map(fn ($p) => [
                        'position' => (int) $p->position,
                        'bibliotheque' => $p->bibliotheque,
                        'adresse' => $p->adresse,
                    ])->values(),
                ],
            ];
        }

        return response()->json([
            'slug' => $lien->slug,
            'cible' => $cible,
            'passage' => $lien->passage,
            'expire_le' => $lien->expire_le ? $lien->expire_le->toIso8601String() : null,
        ]);
    }

    /**
     * Liste par lots les liens courts créés par le membre connecté avec leur nombre de visites.
     */
    public function listerMesLiens(Request $request): JsonResponse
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
        $query = LienCourt::where('user_id', $user->id);

        $total = $query->count();
        $liens = $query->orderByDesc('created_at')
            ->skip(($lotInt - 1) * $tailleInt)
            ->take($tailleInt)
            ->get();

        $elements = $liens->map(fn (LienCourt $l) => $this->formaterLienCourt($l))->values();

        return response()->json([
            'lot' => $lotInt,
            'taille' => $tailleInt,
            'total' => $total,
            'elements' => $elements,
        ]);
    }

    /**
     * Supprime un lien court appartenant au membre connecté (`404` s'il appartient à un autre utilisateur).
     */
    public function supprimerMonLien(string $slug, Request $request): Response|JsonResponse
    {
        $user = $request->user();
        $lien = LienCourt::where('slug', $slug)->where('user_id', $user->id)->first();

        if ($lien === null) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_NOT_FOUND',
                        'champ' => 'slug',
                        'message' => 'Cette ressource n\'existe pas ou n\'est pas visible.',
                    ],
                ],
            ], 404);
        }

        $lien->delete();

        return response()->noContent();
    }

    /**
     * Formate un modèle `LienCourt` vers la structure JSON exacte attendue par le contrat OpenAPI.
     */
    private function formaterLienCourt(LienCourt $lien): array
    {
        if ($lien->type_cible === 'adresse') {
            $cible = [
                'type' => 'adresse',
                'bibliotheque' => $lien->bibliotheque,
                'adresse' => $lien->adresse,
                'niveau' => $lien->niveau,
            ];
        } else {
            $cible = [
                'type' => 'collection',
                'id' => (string) $lien->collection_id,
            ];
        }

        return [
            'slug' => $lien->slug,
            'cible' => $cible,
            'passage' => $lien->passage,
            'visites' => (int) $lien->visites,
            'expire_le' => $lien->expire_le ? $lien->expire_le->toIso8601String() : null,
            'cree_le' => $lien->created_at->toIso8601String(),
        ];
    }
}
