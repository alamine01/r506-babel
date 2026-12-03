<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Annotation;
use App\Models\MarquePage;
use App\Models\Vote;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PageAppController extends Controller
{
    public function hasard(Request $request, BabelService $babelService): JsonResponse
    {
        $adresse = $babelService->auHasard();

        return $this->formaterPageLue($adresse, $request, $babelService);
    }

    public function lirePage(string $adresse, Request $request, BabelService $babelService): JsonResponse
    {
        $babelService->validerAdresse($adresse);

        return $this->formaterPageLue($adresse, $request, $babelService);
    }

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

        // Annotations : publiques non masquées + annotations de l'utilisateur connecté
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
