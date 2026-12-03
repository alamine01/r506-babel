<?php

declare(strict_types=1);

namespace App\Http\Controllers\PorteReseau;

use App\Http\Controllers\Controller;
use App\Models\MarquePage;
use App\Models\Vote;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PagePopulaireReseauController extends Controller
{
    public function lister(Request $request, BabelService $babelService): JsonResponse
    {
        $taille = $request->query('taille', 20);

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

        $tailleInt = (int) $taille;

        $pagesVotes = Vote::select('bibliotheque', 'adresse')->distinct()->get();
        $pagesMarques = MarquePage::select('bibliotheque', 'adresse')->distinct()->get();

        $candidats = $pagesVotes->concat($pagesMarques)
            ->unique(fn ($p) => $p->bibliotheque.'|'.$p->adresse);

        $resultats = [];
        foreach ($candidats as $candidat) {
            $score = $babelService->scorePage($candidat->bibliotheque, $candidat->adresse);

            // Vérifier si la page contient un texte banni
            try {
                if ($candidat->bibliotheque === config('babel_app.identifiant')) {
                    $texte = $babelService->lire($candidat->adresse);
                    if ($babelService->estBannie($texte)) {
                        continue;
                    }
                }
            } catch (\Throwable) {
                // Si l'adresse ne se lit pas localement, continuer
            }

            $resultats[] = [
                'bibliotheque' => $candidat->bibliotheque,
                'adresse' => $candidat->adresse,
                'score' => $score,
            ];
        }

        usort($resultats, fn ($a, $b) => $b['score'] <=> $a['score']);
        $elements = array_slice($resultats, 0, $tailleInt);

        return response()->json([
            'elements' => $elements,
        ]);
    }
}
