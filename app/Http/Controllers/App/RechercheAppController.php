<?php

declare(strict_types=1);

/**
 * Contrôleur de la Porte application pour la recherche locale, la recherche fédérée sur tout le réseau et l'historique membre (stories V4-V6, V15, M8).
 * Orchestre le lancement asynchrone des jobs `InterrogerPairRechercheJob`, le stockage en cache et le polling `GET /recherches-reseau/{identifiant}`.
 * Point clé oral : la recherche réseau renvoie `HTTP 202 Accepted` immédiatement avec le nom du canal Reverb `recherche-reseau.{uuid}`, puis pousse les résultats au fil de l'eau.
 */

namespace App\Http\Controllers\App;

use App\Events\RechercheReseauTerminee;
use App\Http\Controllers\Controller;
use App\Jobs\InterrogerPairRechercheJob;
use App\Models\Bibliotheque;
use App\Models\Recherche;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * Gère les recherches locales, les recherches réseau temps réel et l'historique des recherches d'un membre.
 */
class RechercheAppController extends Controller
{
    /**
     * Exécute une recherche locale (F3 + F2) et l'enregistre dans l'historique si un membre est authentifié (stories V4-V6, M8).
     */
    public function chercher(Request $request, BabelService $babelService): JsonResponse
    {
        $mode = $request->input('mode');
        if (! is_string($mode) || ! in_array($mode, ['exact', 'bruit', 'page'], true)) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_UNKNOWN_MODE',
                        'champ' => 'mode',
                        'message' => 'Le mode doit être exact, bruit ou page.',
                    ],
                ],
            ], 422);
        }

        if (! $request->has('texte') || $request->input('texte') === null || $request->input('texte') === '') {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_EMPTY_QUERY',
                        'champ' => 'texte',
                        'message' => 'Le texte recherché est vide.',
                    ],
                ],
            ], 422);
        }

        $brut = (string) $request->input('texte');
        $texteNormalise = $babelService->normaliser($brut, $mode);

        if ($texteNormalise === '') {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_EMPTY_QUERY',
                        'champ' => 'texte',
                        'message' => 'Le texte recherché est vide.',
                    ],
                ],
            ], 422);
        }

        $longueur = mb_strlen($texteNormalise, 'UTF-8');
        if ($mode === 'page') {
            if ($longueur !== 3200) {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_INVALID_PAGE_LENGTH',
                            'champ' => 'texte',
                            'message' => 'En mode page, le texte doit faire exactement 3 200 caractères.',
                        ],
                    ],
                ], 422);
            }
        } elseif ($longueur > 3200) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_TEXT_TOO_LONG',
                        'champ' => 'texte',
                        'message' => 'Le texte recherché dépasse 3 200 caractères.',
                    ],
                ],
            ], 422);
        }

        $adresse = $babelService->chercher($texteNormalise, $mode);

        $user = auth('sanctum')->user();
        if ($user !== null) {
            Recherche::create([
                'user_id' => $user->id,
                'texte' => $texteNormalise,
                'mode' => $mode,
                'portee' => 'locale',
            ]);
        }

        return response()->json([
            'bibliotheque' => config('babel_app.identifiant'),
            'texte_normalise' => $texteNormalise,
            'mode' => $mode,
            'adresse' => $adresse,
        ]);
    }

    /**
     * Retourne l'historique paginé (`lot`, `taille`) des recherches locales et réseau du membre connecté.
     */
    public function listerHistorique(Request $request): JsonResponse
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
        $query = Recherche::where('user_id', $user->id);

        $total = $query->count();
        $recherches = $query->orderByDesc('created_at')
            ->skip(($lotInt - 1) * $tailleInt)
            ->take($tailleInt)
            ->get();

        $elements = $recherches->map(fn (Recherche $r) => [
            'id' => (string) $r->id,
            'texte' => $r->texte,
            'mode' => $r->mode,
            'portee' => $r->portee,
            'cree_le' => $r->created_at->toIso8601String(),
        ])->values();

        return response()->json([
            'lot' => $lotInt,
            'taille' => $tailleInt,
            'total' => $total,
            'elements' => $elements,
        ]);
    }

    /**
     * Supprime une entrée de l'historique appartenant au membre connecté (`404 ERR_NOT_FOUND` si inexistante ou d'un autre membre).
     */
    public function supprimerHistorique(string $id, Request $request): Response|JsonResponse
    {
        $user = $request->user();
        $recherche = Recherche::where('id', $id)->where('user_id', $user->id)->first();

        if ($recherche === null) {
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

        $recherche->delete();

        return response()->noContent();
    }

    /**
     * Lance une recherche fédérée sur la bibliothèque locale et tous les pairs `en_ligne` (`POST /app/recherches-reseau`, story V15).
     * Choix technique : vérifie le format UUID v4, rejette les doublons en cache (`409 ERR_ALREADY_EXISTS`), stocke l'état 15 min et dispatche un job parallèle par pair.
     */
    public function lancerRechercheReseau(Request $request, BabelService $babelService): JsonResponse
    {
        // Valide strictement l'UUID v4 fourni par Angular (qui s'est déjà abonné au canal WebSocket avant l'appel POST)
        $identifiant = $request->input('identifiant');
        if (
            ! is_string($identifiant)
            || ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $identifiant)
        ) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => 'identifiant',
                        'message' => 'L\'identifiant doit être un UUID v4 valide.',
                    ],
                ],
            ], 422);
        }

        // Refuse la réutilisation d'un identifiant de recherche encore actif en cache (protection anti-collision)
        $cacheKey = "recherche_reseau:{$identifiant}";
        if (Cache::has($cacheKey)) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_ALREADY_EXISTS',
                        'champ' => 'identifiant',
                        'message' => 'Une recherche réseau existe déjà pour cet identifiant.',
                    ],
                ],
            ], 409);
        }

        $mode = $request->input('mode');
        if (! is_string($mode) || ! in_array($mode, ['exact', 'bruit', 'page'], true)) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_UNKNOWN_MODE',
                        'champ' => 'mode',
                        'message' => 'Le mode doit être exact, bruit ou page.',
                    ],
                ],
            ], 422);
        }

        if (! $request->has('texte') || $request->input('texte') === null || $request->input('texte') === '') {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_EMPTY_QUERY',
                        'champ' => 'texte',
                        'message' => 'Le texte recherché est vide.',
                    ],
                ],
            ], 422);
        }

        $texteNormalise = $babelService->normaliser((string) $request->input('texte'), $mode);
        if ($texteNormalise === '') {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_EMPTY_QUERY',
                        'champ' => 'texte',
                        'message' => 'Le texte recherché est vide.',
                    ],
                ],
            ], 422);
        }

        $longueur = mb_strlen($texteNormalise, 'UTF-8');
        if ($mode === 'page') {
            if ($longueur !== 3200) {
                return response()->json([
                    'erreurs' => [
                        [
                            'code' => 'ERR_INVALID_PAGE_LENGTH',
                            'champ' => 'texte',
                            'message' => 'En mode page, le texte doit faire exactement 3 200 caractères.',
                        ],
                    ],
                ], 422);
            }
        } elseif ($longueur > 3200) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_TEXT_TOO_LONG',
                        'champ' => 'texte',
                        'message' => 'Le texte recherché dépasse 3 200 caractères.',
                    ],
                ],
            ], 422);
        }

        $adresseLocale = $babelService->chercher($texteNormalise, $mode);

        $user = auth('sanctum')->user();
        if ($user !== null) {
            Recherche::create([
                'user_id' => $user->id,
                'texte' => $texteNormalise,
                'mode' => $mode,
                'portee' => 'reseau',
            ]);
        }

        // Sépare les pairs joignables (`en_ligne` avec URL API) des pairs absents/hors ligne qui ne seront pas interrogés
        $pairs = Bibliotheque::where('est_locale', false)->get();
        $pairsEnLigne = $pairs->filter(fn (Bibliotheque $p) => $p->etat === 'en_ligne' && ! empty($p->url_api))->values();
        $interroges = $pairsEnLigne->pluck('identifiant')->values()->all();
        $absents = $pairs->reject(fn (Bibliotheque $p) => $p->etat === 'en_ligne' && ! empty($p->url_api))
            ->pluck('identifiant')
            ->values()
            ->all();

        $etatInitial = count($interroges) === 0 ? 'terminee' : 'en_cours';

        $etat = [
            'identifiant' => $identifiant,
            'texte_normalise' => $texteNormalise,
            'mode' => $mode,
            'etat' => $etatInitial,
            'locale' => [
                'bibliotheque' => config('babel_app.identifiant'),
                'adresse' => $adresseLocale,
            ],
            'interroges' => $interroges,
            'absents' => $absents,
            'resultats' => [],
            'lancee_le' => now()->toIso8601String(),
        ];

        // Persiste l'état initial en cache (TTL 15 min) avant de dispatcher les jobs pour éviter toute course critique (race condition)
        Cache::put($cacheKey, $etat, now()->addMinutes(15));

        if (count($pairsEnLigne) === 0) {
            // Aucun pair à interroger : diffuse immédiatement l'événement de fin sur le canal Reverb
            RechercheReseauTerminee::dispatch($identifiant, 0, 0, $absents);
        } else {
            // Déploie un job asynchrone indépendant par pair pour une interrogation parallèle avec timeout 2s
            foreach ($pairsEnLigne as $pair) {
                InterrogerPairRechercheJob::dispatch($identifiant, $pair->id, $texteNormalise, $mode);
            }
        }

        return response()->json([
            'identifiant' => $identifiant,
            'texte_normalise' => $texteNormalise,
            'mode' => $mode,
            'locale' => [
                'bibliotheque' => config('babel_app.identifiant'),
                'adresse' => $adresseLocale,
            ],
            'interroges' => $interroges,
            'absents' => $absents,
            'delai_pair_ms' => 2000,
            'canal' => 'recherche-reseau.'.$identifiant,
        ], 202);
    }

    /**
     * Retourne l'instantané courant d'une recherche réseau depuis le cache (solution de repli par polling si le WebSocket est coupé).
     */
    public function etatRechercheReseau(string $identifiant): JsonResponse
    {
        $etat = Cache::get("recherche_reseau:{$identifiant}");

        if ($etat === null) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_NOT_FOUND',
                        'champ' => 'identifiant',
                        'message' => 'Cette recherche réseau est introuvable ou a expiré.',
                    ],
                ],
            ], 404);
        }

        return response()->json($etat);
    }
}
