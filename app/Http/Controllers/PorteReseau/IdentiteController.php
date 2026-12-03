<?php

declare(strict_types=1);

namespace App\Http\Controllers\PorteReseau;

use App\Http\Controllers\Controller;
use App\Services\BabelService;
use App\Services\ParametresBibliothequeService;
use Illuminate\Http\JsonResponse;

class IdentiteController extends Controller
{
    public function __invoke(BabelService $babelService, ParametresBibliothequeService $parametres): JsonResponse
    {
        return response()->json([
            'identifiant' => config('babel_app.identifiant'),
            'nom' => $parametres->nom(),
            'description' => $parametres->description(),
            'empreinte_cle' => $babelService->empreinte(),
            'algorithme' => 'babel-moteur/v1',
            'contrat' => config('babel_app.contrat', '1.1.0'),
            'application_web' => config('babel_app.application_web'),
        ]);
    }
}
