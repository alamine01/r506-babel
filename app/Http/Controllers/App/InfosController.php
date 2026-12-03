<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Services\BabelService;
use App\Services\ParametresBibliothequeService;
use Illuminate\Http\JsonResponse;

class InfosController extends Controller
{
    public function __invoke(BabelService $babelService, ParametresBibliothequeService $parametres): JsonResponse
    {
        $reverbKey = config('broadcasting.connections.reverb.key');
        $reverbHost = config('broadcasting.connections.reverb.options.host');
        $reverbPort = (int) config('broadcasting.connections.reverb.options.port', 8080);
        $reverbTls = (bool) config('broadcasting.connections.reverb.options.useTLS', false);

        $tempsReel = (is_string($reverbKey) && $reverbKey !== '' && is_string($reverbHost) && $reverbHost !== '')
            ? [
                'protocole' => 'pusher',
                'cle' => $reverbKey,
                'hote' => $reverbHost,
                'port' => $reverbPort,
                'tls' => $reverbTls,
            ]
            : null;

        return response()->json([
            'identifiant' => config('babel_app.identifiant'),
            'nom' => $parametres->nom(),
            'description' => $parametres->description(),
            'empreinte_cle' => $babelService->empreinte(),
            'algorithme' => 'babel-moteur/v1',
            'contrat' => config('babel_app.contrat', '1.1.0'),
            'application_web' => config('babel_app.application_web'),
            'inscriptions_ouvertes' => $parametres->inscriptionsOuvertes(),
            'constantes' => [
                'alphabet' => 'abcdefghijklmnopqrstuvwxyz ,.',
                'longueur_page' => 3200,
                'murs' => 4,
                'etageres' => 5,
                'volumes' => 32,
                'pages' => 410,
                'longueur_max_hexagone' => 3004,
                'dernier_hexagone' => $babelService->dernierHexagone(),
            ],
            'limites' => [
                'taille_lot_max' => 50,
                'annotation_max' => 2000,
                'motif_signalement_max' => 500,
                'nom_collection_max' => 100,
                'description_collection_max' => 1000,
                'pseudo_max' => 30,
                'mot_de_passe_min' => 8,
                'duree_lien_visiteur_jours' => (int) config('babel_app.duree_lien_visiteur_jours', 1),
                'import_max_octets' => 10485760,
            ],
            'reseau' => [
                'delai_pair_ms' => 2000,
            ],
            'temps_reel' => $tempsReel,
        ]);
    }
}
