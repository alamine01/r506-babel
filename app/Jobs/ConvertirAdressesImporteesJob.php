<?php

declare(strict_types=1);

/**
 * Job asynchrone de conversion des adresses importées depuis une autre bibliothèque Babel (story M12).
 * Comme chaque bibliothèque a sa propre `BABEL_KEY`, une même adresse désigne deux textes différents d'une bibliothèque à l'autre.
 * Point clé oral : lit les textes d'origine par lots de 50 via `POST {url_api}/lectures` puis recalcule l'adresse locale exacte via `chercher($texte, 'page')`.
 */

namespace App\Jobs;

use App\Models\Annotation;
use App\Models\Bibliotheque;
use App\Models\CollectionPage;
use App\Models\MarquePage;
use App\Services\BabelService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Traduit en tâche de fond les marque-pages, pages de collections et annotations marqués `a_convertir = true` pour un utilisateur.
 */
class ConvertirAdressesImporteesJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 60;

    /**
     * @param  int  $userId  Identifiant du membre dont les adresses importées doivent être converties.
     */
    public function __construct(
        public readonly int $userId,
    ) {}

    /**
     * Regroupe les adresses étrangères par bibliothèque d'origine, interroge `POST /lectures` par lots de 50 et met à jour la base locale.
     * Choix technique : gère aussi la déduplication des marque-pages en cas de collision avec un marque-page local déjà existant.
     */
    public function handle(BabelService $babelService): void
    {
        $biblioLocale = (string) config('babel_app.identifiant');

        // Mémorise l'horodatage de tentative pour l'endpoint de suivi `GET /api/v1/app/moi/import`
        Cache::put(
            "import_derniere_tentative:{$this->userId}",
            now()->toIso8601String(),
            now()->addDays(7),
        );

        $marquePages = MarquePage::where('user_id', $this->userId)
            ->where('a_convertir', true)
            ->get();

        $collectionPages = CollectionPage::whereHas('collection', fn ($q) => $q->where('user_id', $this->userId))
            ->where('a_convertir', true)
            ->get();

        $annotations = Annotation::where('user_id', $this->userId)
            ->where('a_convertir', true)
            ->get();

        /** @var array<string, array<string, bool>> $adressesParBiblio */
        $adressesParBiblio = [];

        foreach ($marquePages as $mp) {
            $adressesParBiblio[$mp->bibliotheque][$mp->adresse] = true;
        }
        foreach ($collectionPages as $cp) {
            $adressesParBiblio[$cp->bibliotheque][$cp->adresse] = true;
        }
        foreach ($annotations as $ann) {
            $adressesParBiblio[$ann->bibliotheque][$ann->adresse] = true;
        }

        foreach ($adressesParBiblio as $biblioOrigine => $adressesMap) {
            $pair = Bibliotheque::where('identifiant', $biblioOrigine)->first();
            if ($pair === null || empty($pair->url_api)) {
                continue;
            }

            $baseUrl = rtrim((string) $pair->url_api, '/');
            $adressesUniques = array_keys($adressesMap);

            // Découpe en lots de 50 adresses (taille maximale autorisée par le contrat sur `POST /api/v1/lectures`)
            foreach (array_chunk($adressesUniques, 50) as $lot) {
                try {
                    $response = Http::connectTimeout(2)
                        ->timeout(2)
                        ->acceptJson()
                        ->post($baseUrl.'/lectures', [
                            'adresses' => $lot,
                        ]);

                    if (! $response->successful()) {
                        continue;
                    }

                    $data = $response->json();
                    if (! is_array($data) || ! isset($data['elements']) || ! is_array($data['elements'])) {
                        continue;
                    }

                    foreach ($data['elements'] as $item) {
                        if (
                            ! is_array($item)
                            || ! isset($item['adresse'], $item['texte'])
                            || ! is_string($item['adresse'])
                            || ! is_string($item['texte'])
                            || $item['texte'] === ''
                        ) {
                            continue;
                        }

                        $ancienneAdresse = $item['adresse'];
                        $texte = $item['texte'];

                        // Calcule l'adresse équivalente dans NOTRE bibliothèque grâce au mode `page` (3 200 caractères exacts)
                        try {
                            $nouvelleAdresse = $babelService->chercher($texte, 'page');
                        } catch (\Throwable) {
                            continue;
                        }

                        $posDeuxPoints = strrpos($nouvelleAdresse, ':');
                        $empreinteLivre = $posDeuxPoints !== false
                            ? substr($nouvelleAdresse, 0, $posDeuxPoints)
                            : $nouvelleAdresse;

                        // Mise à jour des marque-pages (avec gestion d'un éventuel doublon local)
                        $mpsCibles = MarquePage::where('user_id', $this->userId)
                            ->where('bibliotheque', $biblioOrigine)
                            ->where('adresse', $ancienneAdresse)
                            ->where('a_convertir', true)
                            ->get();

                        foreach ($mpsCibles as $mp) {
                            $doublon = MarquePage::where('user_id', $this->userId)
                                ->where('bibliotheque', $biblioLocale)
                                ->where('adresse', $nouvelleAdresse)
                                ->where('id', '!=', $mp->id)
                                ->first();

                            if ($doublon !== null) {
                                if ($doublon->titre === null && $mp->titre !== null) {
                                    $doublon->titre = $mp->titre;
                                    $doublon->save();
                                }
                                $mp->delete();
                            } else {
                                $mp->bibliotheque = $biblioLocale;
                                $mp->adresse = $nouvelleAdresse;
                                $mp->empreinte_livre = $empreinteLivre;
                                $mp->a_convertir = false;
                                $mp->save();
                            }
                        }

                        // Mise à jour des pages de collections
                        CollectionPage::whereHas('collection', fn ($q) => $q->where('user_id', $this->userId))
                            ->where('bibliotheque', $biblioOrigine)
                            ->where('adresse', $ancienneAdresse)
                            ->where('a_convertir', true)
                            ->update([
                                'bibliotheque' => $biblioLocale,
                                'adresse' => $nouvelleAdresse,
                                'a_convertir' => false,
                            ]);

                        // Mise à jour des annotations
                        Annotation::where('user_id', $this->userId)
                            ->where('bibliotheque', $biblioOrigine)
                            ->where('adresse', $ancienneAdresse)
                            ->where('a_convertir', true)
                            ->update([
                                'bibliotheque' => $biblioLocale,
                                'adresse' => $nouvelleAdresse,
                                'a_convertir' => false,
                            ]);
                    }
                } catch (\Throwable) {
                    continue;
                }
            }
        }
    }
}
