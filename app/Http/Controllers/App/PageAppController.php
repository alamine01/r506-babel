<?php

declare(strict_types=1);

/**
 * Contrôleur de la Porte application dédié à la lecture enrichie de pages, au tirage aléatoire et aux votes (`/app/hasard`, `/app/pages/{adresse}`, stories V1, V9, V14, M7).
 * Combine le texte calculé par le moteur (F1/F7) avec les métadonnées sociales stockées en base (score, vote, marque-page, annotations visibles).
 * Point clé oral : les routes publiques acceptent un jeton Sanctum optionnel (`auth('sanctum')->user()`) pour personnaliser `mon_vote`, `marque_page` et la visibilité des annotations.
 */

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Annotation;
use App\Models\MarquePage;
use App\Models\Vote;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sert les pages enrichies (lecture, hasard) et la gestion des votes membres (+1 / -1).
 */
class PageAppController extends Controller
{
    /**
     * Tire une page uniforme au hasard (F7 via GMP) et la renvoie au format enrichi `PageLue` (story V9).
     */
    public function hasard(Request $request, BabelService $babelService): JsonResponse
    {
        $adresse = $babelService->auHasard();

        return $this->formaterPageLue($adresse, $request, $babelService);
    }

    /**
     * Valide l'adresse (F5) puis renvoie la page de 3 200 caractères accompagnée de son score et de ses annotations (stories V1, V14).
     */
    public function lirePage(string $adresse, Request $request, BabelService $babelService): JsonResponse
    {
        $babelService->validerAdresse($adresse);

        return $this->formaterPageLue($adresse, $request, $babelService);
    }

    /**
     * Enregistre ou met à jour le vote (+1 ou -1) du membre connecté sur une page et renvoie le nouveau score (story M7).
     * Choix technique : `updateOrCreate` sur `(user_id, bibliotheque, adresse)` rend le `PUT` strictement idempotent.
     */
    public function voter(string $adresse, Request $request, BabelService $babelService): JsonResponse
    {
        $babelService->validerAdresse($adresse);

        $valeur = $request->input('valeur');
        if (! in_array($valeur, [1, -1], true)) {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_INVALID_PARAMETER',
                        'champ' => 'valeur',
                        'message' => 'La valeur du vote doit être 1 ou -1.',
                    ],
                ],
            ], 422);
        }

        $user = $request->user();
        $biblio = (string) config('babel_app.identifiant');

        Vote::updateOrCreate(
            [
                'user_id' => $user->id,
                'bibliotheque' => $biblio,
                'adresse' => $adresse,
            ],
            [
                'valeur' => (int) $valeur,
            ]
        );

        $score = $babelService->scorePage($biblio, $adresse);

        return response()->json([
            'score' => $score,
            'mon_vote' => (int) $valeur,
        ]);
    }

    /**
     * Supprime le vote du membre connecté sur cette page et recalcule le score global (`DELETE /app/pages/{adresse}/vote`).
     */
    public function annulerVote(string $adresse, Request $request, BabelService $babelService): JsonResponse
    {
        $babelService->validerAdresse($adresse);

        $user = $request->user();
        $biblio = (string) config('babel_app.identifiant');

        Vote::where('user_id', $user->id)
            ->where('bibliotheque', $biblio)
            ->where('adresse', $adresse)
            ->delete();

        $score = $babelService->scorePage($biblio, $adresse);

        return response()->json([
            'score' => $score,
            'mon_vote' => null,
        ]);
    }

    /**
     * Assemble la réponse `PageLue` : texte moteur, adresse du livre, contexte utilisateur optionnel et annotations filtrées.
     */
    private function formaterPageLue(string $adresse, Request $request, BabelService $babelService): JsonResponse
    {
        $texte = $babelService->lire($adresse);
        $biblio = (string) config('babel_app.identifiant');

        $posDeuxPoints = strrpos($adresse, ':');
        $adresseLivre = $posDeuxPoints !== false ? substr($adresse, 0, $posDeuxPoints) : $adresse;

        $user = auth('sanctum')->user();

        $monVote = null;
        $monMarquePage = null;

        if ($user !== null) {
            $vote = Vote::where('user_id', $user->id)
                ->where('bibliotheque', $biblio)
                ->where('adresse', $adresse)
                ->first();
            if ($vote !== null) {
                $monVote = (int) $vote->valeur;
            }

            $mp = MarquePage::where('user_id', $user->id)
                ->where('bibliotheque', $biblio)
                ->where('adresse', $adresse)
                ->first();
            if ($mp !== null) {
                $monMarquePage = [
                    'id' => (string) $mp->id,
                    'titre' => $mp->titre,
                ];
            }
        }

        $score = $babelService->scorePage($biblio, $adresse);

        // Annotations : un visiteur ne voit que les publiques non masquées ; un membre connecté voit en plus toutes ses propres annotations (même privées ou masquées).
        $query = Annotation::where('bibliotheque', $biblio)
            ->where('adresse', $adresse)
            ->with(['user']);

        if ($user !== null) {
            $query->where(function ($q) use ($user) {
                $q->where(function ($sub) {
                    $sub->where('est_publique', true)
                        ->where('masquee', false);
                })->orWhere('user_id', $user->id);
            });
        } else {
            $query->where('est_publique', true)
                ->where('masquee', false);
        }

        $annotationsList = $query->orderByDesc('created_at')->get();

        $annotations = $annotationsList->map(function (Annotation $ann) use ($user) {
            $estAMoi = $user !== null && $ann->user_id === $user->id;

            return [
                'id' => (string) $ann->id,
                'bibliotheque' => $ann->bibliotheque,
                'adresse' => $ann->adresse,
                'contenu' => $ann->contenu,
                'est_publique' => (bool) $ann->est_publique,
                'masquee' => (bool) $ann->masquee,
                'a_convertir' => (bool) $ann->a_convertir,
                'auteur' => [
                    'pseudo' => $ann->user?->pseudo ?? 'Anonyme',
                ],
                'est_a_moi' => $estAMoi,
                'cree_le' => $ann->created_at->toIso8601String(),
                'maj_le' => $ann->updated_at->toIso8601String(),
            ];
        })->values();

        return response()->json([
            'bibliotheque' => $biblio,
            'adresse' => $adresse,
            'adresse_livre' => $adresseLivre,
            'texte' => $texte,
            'score' => $score,
            'mon_vote' => $monVote,
            'marque_page' => $monMarquePage,
            'annotations' => $annotations,
        ]);
    }
}
