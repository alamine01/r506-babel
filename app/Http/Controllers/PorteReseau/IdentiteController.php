<?php

declare(strict_types=1);

/**
 * Contrôleur de la Porte réseau (`GET /api/v1/identite`, story B6).
 * Expose la carte d'identité publique de la bibliothèque aux pairs et à la plateforme de conformité.
 * Point clé oral : renvoie l'empreinte SHA-256 de la clé (`empreinte_cle`, F8) et lit dynamiquement `nom`/`description` configurés dans Filament.
 */

namespace App\Http\Controllers\PorteReseau;

use App\Http\Controllers\Controller;
use App\Services\BabelService;
use App\Services\ParametresBibliothequeService;
use Illuminate\Http\JsonResponse;

/**
 * Contrôleur invocable servant l'identité réseau de la bibliothèque.
 */
class IdentiteController extends Controller
{
    /**
     * Retourne l'identité JSON conforme au schéma `Identite` (identifiant, nom, description, empreinte de clé, contrat 1.1.0).
     * Choix technique : `ParametresBibliothequeService` évite de redéployer `.env` lors d'un changement de nom/description dans le back-office (A8).
     */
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
