<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Events\RechercheReseauTerminee;
use App\Events\ResultatRechercheReseau;
use App\Models\Bibliotheque;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class InterrogerPairRechercheJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 10;

    public function __construct(
        public readonly string $identifiant,
        public readonly int $pairId,
        public readonly string $texteNormalise,
        public readonly string $mode,
    ) {}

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
            $url = rtrim((string) $pair->url_api, '/').'/recherches';
            $response = Http::connectTimeout(2)
                ->timeout(2)
                ->acceptJson()
                ->post($url, [
                    'texte' => $this->texteNormalise,
                    'mode' => $this->mode,
                ]);

            if ($response->status() === 429) {
                $statut = 'occupe';
            } elseif ($response->successful()) {
                $data = $response->json();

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

        ResultatRechercheReseau::dispatch($this->identifiant, $resultat);

        if ($estTerminee && $bilan !== null) {
            RechercheReseauTerminee::dispatch(
                $this->identifiant,
                $bilan['interroges'],
                $bilan['ont_repondu'],
                $bilan['absents'],
            );
        }
    }

    private function enregistrerEchec(Bibliotheque $pair): void
    {
        $pair->echecs_consecutifs = ($pair->echecs_consecutifs ?? 0) + 1;
        if ($pair->echecs_consecutifs >= 3) {
            $pair->etat = 'hors_ligne';
        }
        $pair->save();
    }
}
