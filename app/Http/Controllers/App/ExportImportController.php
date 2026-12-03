<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Jobs\ConvertirAdressesImporteesJob;
use App\Models\Annotation;
use App\Models\Collection;
use App\Models\CollectionPage;
use App\Models\LienCourt;
use App\Models\MarquePage;
use App\Models\Recherche;
use App\Models\Vote;
use App\Services\BabelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ExportImportController extends Controller
{
    public function exporter(Request $request): JsonResponse
    {
        $user = $request->user();
        $biblio = (string) config('babel_app.identifiant');

        $marquePages = $user->marquePages()->orderBy('id')->get()->map(fn (MarquePage $mp) => [
            'bibliotheque' => $mp->bibliotheque,
            'adresse' => $mp->adresse,
            'titre' => $mp->titre,
            'cree_le' => $mp->created_at->toIso8601String(),
        ])->values()->all();

        $collections = $user->collections()->with('pages')->orderBy('id')->get()->map(fn (Collection $c) => [
            'nom' => $c->nom,
            'description' => $c->description ?? '',
            'est_publique' => (bool) $c->est_publique,
            'pages' => $c->pages->map(fn (CollectionPage $cp) => [
                'position' => (int) $cp->position,
                'bibliotheque' => $cp->bibliotheque,
                'adresse' => $cp->adresse,
            ])->values()->all(),
            'cree_le' => $c->created_at->toIso8601String(),
        ])->values()->all();

        $annotations = $user->annotations()->orderBy('id')->get()->map(fn (Annotation $a) => [
            'bibliotheque' => $a->bibliotheque,
            'adresse' => $a->adresse,
            'contenu' => $a->contenu,
            'est_publique' => (bool) $a->est_publique,
            'cree_le' => $a->created_at->toIso8601String(),
            'maj_le' => $a->updated_at->toIso8601String(),
        ])->values()->all();

        $votes = $user->votes()->orderBy('id')->get()->map(fn (Vote $v) => [
            'bibliotheque' => $v->bibliotheque,
            'adresse' => $v->adresse,
            'valeur' => (int) $v->valeur,
            'cree_le' => $v->created_at->toIso8601String(),
        ])->values()->all();

        $recherches = $user->recherches()->orderBy('id')->get()->map(fn (Recherche $r) => [
            'texte' => $r->texte,
            'mode' => $r->mode,
            'portee' => $r->portee,
            'cree_le' => $r->created_at->toIso8601String(),
        ])->values()->all();

        $liensCourts = $user->liensCourts()->orderBy('id')->get()->map(function (LienCourt $l) {
            if ($l->type_cible === 'adresse') {
                $cible = [
                    'type' => 'adresse',
                    'bibliotheque' => $l->bibliotheque,
                    'adresse' => $l->adresse,
                ];
            } else {
                $cible = [
                    'type' => 'collection',
                    'collection' => 0,
                ];
            }

            return [
                'slug' => $l->slug,
                'cible' => $cible,
                'passage' => $l->passage,
                'visites' => (int) $l->visites,
                'expire_le' => $l->expire_le ? $l->expire_le->toIso8601String() : null,
                'cree_le' => $l->created_at->toIso8601String(),
            ];
        })->values()->all();

        $export = [
            'format' => 'babel-export/v1',
            'exporte_le' => now()->toIso8601String(),
            'bibliotheque' => $biblio,
            'profil' => [
                'pseudo' => $user->pseudo,
                'email' => $user->email,
                'cree_le' => $user->created_at->toIso8601String(),
            ],
            'marque_pages' => $marquePages,
            'collections' => $collections,
            'annotations' => $annotations,
            'votes' => $votes,
            'recherches' => $recherches,
            'liens_courts' => $liensCourts,
        ];

        $filename = sprintf('babel-export-%s-%s.json', $user->pseudo, now()->format('Ymd-His'));

        return response()->json($export, 200, [
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function importer(Request $request, BabelService $babelService): JsonResponse
    {
        $user = $request->user();
        $donnees = $request->all();

        if (! isset($donnees['format']) || $donnees['format'] !== 'babel-export/v1') {
            return response()->json([
                'erreurs' => [
                    [
                        'code' => 'ERR_INVALID_IMPORT',
                        'champ' => 'format',
                        'message' => 'Le format doit être babel-export/v1.',
                    ],
                ],
            ], 422);
        }

        $importesMarquePages = 0;
        $fusionnesMarquePages = 0;
        $importesCollections = 0;
        $importesAnnotations = 0;
        $totalAConvertir = 0;

        $biblioLocale = (string) config('babel_app.identifiant');

        DB::transaction(function () use (
            $donnees,
            $user,
            $biblioLocale,
            &$importesMarquePages,
            &$fusionnesMarquePages,
            &$importesCollections,
            &$importesAnnotations,
            &$totalAConvertir
        ) {
            // 1. Marque-pages
            if (isset($donnees['marque_pages']) && is_array($donnees['marque_pages'])) {
                foreach ($donnees['marque_pages'] as $mpData) {
                    $bib = (string) ($mpData['bibliotheque'] ?? $biblioLocale);
                    $adr = (string) ($mpData['adresse'] ?? '');
                    $titre = $mpData['titre'] ?? null;
                    $aConvertir = $bib !== $biblioLocale;

                    $existant = MarquePage::where('user_id', $user->id)
                        ->where('bibliotheque', $bib)
                        ->where('adresse', $adr)
                        ->first();

                    if ($existant !== null) {
                        $fusionnesMarquePages++;
                        if ($titre !== null && $existant->titre === null) {
                            $existant->titre = $titre;
                            $existant->save();
                        }
                    } else {
                        $posDeuxPoints = strrpos($adr, ':');
                        $empreinteLivre = $posDeuxPoints !== false ? substr($adr, 0, $posDeuxPoints) : $adr;

                        MarquePage::create([
                            'user_id' => $user->id,
                            'bibliotheque' => $bib,
                            'adresse' => $adr,
                            'empreinte_livre' => $empreinteLivre,
                            'titre' => $titre,
                            'a_convertir' => $aConvertir,
                        ]);
                        $importesMarquePages++;
                        if ($aConvertir) {
                            $totalAConvertir++;
                        }
                    }
                }
            }

            // 2. Collections
            if (isset($donnees['collections']) && is_array($donnees['collections'])) {
                foreach ($donnees['collections'] as $cData) {
                    $col = Collection::create([
                        'user_id' => $user->id,
                        'nom' => (string) ($cData['nom'] ?? 'Collection importée'),
                        'description' => (string) ($cData['description'] ?? ''),
                        'est_publique' => false, // Toujours privée à l'import
                        'masquee' => false,
                    ]);
                    $importesCollections++;

                    if (isset($cData['pages']) && is_array($cData['pages'])) {
                        foreach ($cData['pages'] as $pData) {
                            $pBib = (string) ($pData['bibliotheque'] ?? $biblioLocale);
                            $pAdr = (string) ($pData['adresse'] ?? '');
                            $pPos = (int) ($pData['position'] ?? 1);
                            $pAConvertir = $pBib !== $biblioLocale;

                            CollectionPage::create([
                                'collection_id' => $col->id,
                                'position' => $pPos,
                                'bibliotheque' => $pBib,
                                'adresse' => $pAdr,
                                'a_convertir' => $pAConvertir,
                            ]);

                            if ($pAConvertir) {
                                $totalAConvertir++;
                            }
                        }
                    }
                }
            }

            // 3. Annotations
            if (isset($donnees['annotations']) && is_array($donnees['annotations'])) {
                foreach ($donnees['annotations'] as $aData) {
                    $aBib = (string) ($aData['bibliotheque'] ?? $biblioLocale);
                    $aAdr = (string) ($aData['adresse'] ?? '');
                    $aContenu = (string) ($aData['contenu'] ?? '');
                    $aPublique = (bool) ($aData['est_publique'] ?? false);
                    $aAConvertir = $aBib !== $biblioLocale;

                    Annotation::create([
                        'user_id' => $user->id,
                        'bibliotheque' => $aBib,
                        'adresse' => $aAdr,
                        'contenu' => $aContenu,
                        'est_publique' => $aPublique,
                        'masquee' => false,
                        'a_convertir' => $aAConvertir,
                    ]);
                    $importesAnnotations++;
                    if ($aAConvertir) {
                        $totalAConvertir++;
                    }
                }
            }
        });

        if ($totalAConvertir > 0) {
            ConvertirAdressesImporteesJob::dispatch($user->id);
        }

        return response()->json([
            'importes' => [
                'marque_pages' => $importesMarquePages,
                'collections' => $importesCollections,
                'annotations' => $importesAnnotations,
            ],
            'fusionnes' => $fusionnesMarquePages,
            'a_convertir' => $totalAConvertir,
        ]);
    }

    public function etatImport(Request $request): JsonResponse
    {
        $user = $request->user();

        $mpCount = MarquePage::where('user_id', $user->id)->where('a_convertir', true)->count();
        $cpCount = CollectionPage::whereHas('collection', fn ($q) => $q->where('user_id', $user->id))
            ->where('a_convertir', true)
            ->count();
        $anCount = Annotation::where('user_id', $user->id)->where('a_convertir', true)->count();

        $totalAConvertir = $mpCount + $cpCount + $anCount;
        $derniereTentative = Cache::get("import_derniere_tentative:{$user->id}");

        return response()->json([
            'a_convertir' => $totalAConvertir,
            'derniere_tentative_le' => is_string($derniereTentative) ? $derniereTentative : null,
        ]);
    }
}
