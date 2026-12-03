<?php

declare(strict_types=1);

/**
 * Job asynchrone chargé d'interroger un pair du réseau pendant une recherche fédérée (story V15).
 * Exécuté en parallèle (un job par pair `en_ligne`) avec un timeout strict de 2 secondes conformément au contrat réseau.
 * Point clé oral : utilise `Cache::lock` pour éviter les écritures concurrentes sur le cache et diffuse les événements Reverb `resultat` puis `terminee`.
 */

namespace App\Jobs;

use App\Events\RechercheReseauTerminee;
use App\Events\ResultatRechercheReseau;
use App\Models\Bibliotheque;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Interroge `POST {url_api}/recherches` d'un pair, met à jour son état de santé, consolide le cache et diffuse via Reverb.
 */
class InterrogerPairRechercheJob implements ShouldQueue
{
    use Queueable;

    /** Une seule tentative : un pair lent ou en panne ne doit pas bloquer une recherche temps réel. */
    public int $tries = 1;

    public int $timeout = 10;

    /**
     * Capture uniquement des types scalaires (UUID, ID du pair, texte déjà normalisé, mode) pour une sérialisation fiable en file.
     */
    public function __construct(
        public readonly string $identifiant,
        public readonly int $pairId,
        public readonly string $texteNormalise,
        public readonly string $mode,
    ) {}

    /**
     * Exécute l'appel HTTP vers le pair, classe la réponse (`trouve`, `occupe` sur 429, `sans_reponse`), met à jour le cache sous verrou et diffuse sur Reverb.
     * Choix technique : un HTTP 429 (`occupe`) n'incrémente jamais `echecs_consecutifs`, contrairement aux timeouts et réponses hors contrat.
     */
    public function handle(): void
    {
        $pair = Bibliotheque::find($this->pairId);
        if ($pair === null) {
            return;
        }

        $statut = 'sans_reponse';
        $adresse = null;
        $texteNormalisePair = null;

        try {
            // Timeout strict de 2 secondes imposé par le contrat OpenAPI (`x-babel-delai-max-ms: 2000`)
            $url = rtrim((string) $pair->url_api, '/').'/recherches';
            $response = Http::connectTimeout(2)
                ->timeout(2)
                ->acceptJson()
                ->post($url, [
                    'texte' => $this->texteNormalise,
                    'mode' => $this->mode,
                ]);

            if ($response->status() === 429) {
                // Quota dépassé chez le pair : il est en ligne mais occupé, donc pas comptabilisé comme panne
                $statut = 'occupe';
            } elseif ($response->successful()) {
                $data = $response->json();

                // Validation défensive du schéma JSON renvoyé par le pair (protection contre un serveur hors contrat)
                if (
                    is_array($data)
                    && isset($data['bibliotheque'], $data['texte_normalise'], $data['mode'], $data['adresse'])
                    && is_string($data['bibliotheque'])
                    && is_string($data['texte_normalise'])
                    && is_string($data['mode'])
                    && is_string($data['adresse'])
                    && $data['adresse'] !== ''
                ) {
                    $statut = 'trouve';
                    $adresse = $data['adresse'];
                    $texteNormalisePair = $data['texte_normalise'];

                    $pair->echecs_consecutifs = 0;
                    $pair->dernier_contact_le = now();
                    $pair->save();
                } else {
                    $this->enregistrerEchec($pair);
                }
            } else {
                $this->enregistrerEchec($pair);
            }
        } catch (\Throwable) {
            $this->enregistrerEchec($pair);
        }

        $resultat = [
            'bibliotheque' => $pair->identifiant,
            'statut' => $statut,
            'adresse' => $adresse,
            'texte_normalise' => $texteNormalisePair,
            'recu_le' => now()->toIso8601String(),
        ];

        $cacheKey = "recherche_reseau:{$this->identifiant}";
        $estTerminee = false;
        $bilan = null;

        // Verrou atomique (`Cache::lock`) indispensable car plusieurs workers mettent à jour la même clé en parallèle.
        // Empêche la perte d'un résultat (lost update) et garantit que l'événement `terminee` n'est émis qu'une seule fois.
        Cache::lock("lock:recherche_reseau:{$this->identifiant}", 5)->block(5, function () use ($cacheKey, $resultat, &$estTerminee, &$bilan): void {
            $etat = Cache::get($cacheKey);
            if (! is_array($etat)) {
                return;
            }

            $dejaPresent = false;
            foreach ($etat['resultats'] as $existant) {
                if (($existant['bibliotheque'] ?? null) === $resultat['bibliotheque']) {
                    $dejaPresent = true;
                    break;
                }
            }

            if (! $dejaPresent) {
                $etat['resultats'][] = $resultat;
            }

            if (count($etat['resultats']) >= count($etat['interroges']) && $etat['etat'] !== 'terminee') {
                $etat['etat'] = 'terminee';
                $estTerminee = true;

                $ontRepondu = 0;
                $absentsComplets = $etat['absents'] ?? [];
                foreach ($etat['resultats'] as $res) {
                    if ($res['statut'] === 'trouve') {
                        $ontRepondu++;
                    } else {
                        $absentsComplets[] = $res['bibliotheque'];
                    }
                }

                $bilan = [
                    'interroges' => count($etat['interroges']),
                    'ont_repondu' => $ontRepondu,
                    'absents' => array_values(array_unique($absentsComplets)),
                ];
            }

            Cache::put($cacheKey, $etat, now()->addMinutes(15));
        });

        // Diffusion temps réel via Laravel Reverb en dehors du verrou pour ne pas bloquer les autres workers
        ResultatRechercheReseau::dispatch($this->identifiant, $resultat);

        if ($estTerminee && $bilan !== null) {
            // Tous les pairs interrogés ont répondu ou expiré : envoie le bilan final au front-end Angular
            RechercheReseauTerminee::dispatch(
                $this->identifiant,
                $bilan['interroges'],
                $bilan['ont_repondu'],
                $bilan['absents'],
            );
        }
    }

    /**
     * Incrémente le compteur d'échecs du pair et le bascule `hors_ligne` au bout de 3 échecs consécutifs (règle réseau A9).
     */
    private function enregistrerEchec(Bibliotheque $pair): void
    {
        $pair->echecs_consecutifs = ($pair->echecs_consecutifs ?? 0) + 1;
        if ($pair->echecs_consecutifs >= 3) {
            $pair->etat = 'hors_ligne';
        }
        $pair->save();
    }
}
