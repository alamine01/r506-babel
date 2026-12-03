<?php

declare(strict_types=1);

/**
 * Commande Artisan planifiée chaque minute (`babel:verifier-pairs`) pour surveiller l'état du réseau Babel (stories A7 et A9).
 * Également déclenchable manuellement par l'administrateur depuis le bouton « Tester maintenant » dans Filament.
 * Point clé oral : détecte les pannes (3 échecs => `hors_ligne`), les changements de clé (`cle_changee_le`) et synchronise les textes bannis avec `BABEL_NETWORK_TOKEN`.
 */

namespace App\Console\Commands;

use App\Models\Bibliotheque;
use App\Models\TexteBanni;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Sonde l'identité et relève les textes bannis de chaque bibliothèque pair configurée en base.
 */
class VerifierPairsCommand extends Command
{
    protected $signature = 'babel:verifier-pairs';

    protected $description = 'Vérifie l\'identité et la disponibilité des bibliothèques pairs et relève leurs textes bannis.';

    /**
     * Parcourt tous les pairs distants : teste `GET /identite` (timeout 2s), met à jour leur statut/empreinte, puis collecte leurs textes bannis.
     * Choix technique : ne bascule un pair en `hors_ligne` qu'après 3 échecs consécutifs pour tolérer les micro-coupures réseau.
     */
    public function handle(): int
    {
        $pairs = Bibliotheque::where('est_locale', false)
            ->whereNotNull('url_api')
            ->get();

        if ($pairs->isEmpty()) {
            $this->info('Aucun pair configuré.');

            return self::SUCCESS;
        }

        $networkToken = (string) config('babel_app.network_token');

        foreach ($pairs as $pair) {
            $baseUrl = rtrim((string) $pair->url_api, '/');
            $identiteOk = false;

            try {
                $response = Http::connectTimeout(2)
                    ->timeout(2)
                    ->acceptJson()
                    ->get($baseUrl.'/identite');

                if ($response->successful()) {
                    $data = $response->json();

                    if (
                        is_array($data)
                        && isset($data['identifiant'], $data['nom'], $data['empreinte_cle'])
                        && is_string($data['identifiant'])
                        && is_string($data['nom'])
                        && is_string($data['empreinte_cle'])
                        && $data['empreinte_cle'] !== ''
                    ) {
                        $identiteOk = true;
                        $nouvelleEmpreinte = $data['empreinte_cle'];

                        // Si le pair avait déjà une empreinte connue différente, signale un changement de clé (adresses existantes invalidées)
                        if ($pair->empreinte_cle !== null && $pair->empreinte_cle !== $nouvelleEmpreinte) {
                            $pair->cle_changee_le = now();
                        }

                        $pair->empreinte_cle = $nouvelleEmpreinte;
                        $pair->nom = $data['nom'];
                        if (isset($data['description']) && is_string($data['description'])) {
                            $pair->description = $data['description'];
                        }
                        if (array_key_exists('application_web', $data) && (is_string($data['application_web']) || $data['application_web'] === null)) {
                            $pair->application_web = $data['application_web'];
                        }
                        $pair->etat = 'en_ligne';
                        $pair->echecs_consecutifs = 0;
                        $pair->dernier_contact_le = now();
                        $pair->save();

                        $this->info("Pair {$pair->identifiant} : en ligne.");
                    } else {
                        $this->enregistrerEchec($pair);
                    }
                } else {
                    $this->enregistrerEchec($pair);
                }
            } catch (\Throwable) {
                $this->enregistrerEchec($pair);
            }

            if ($identiteOk) {
                $this->releverTextesBannis($pair, $baseUrl, $networkToken);
            }
        }

        return self::SUCCESS;
    }

    /**
     * Incrémente les échecs consécutifs et marque le pair `hors_ligne` dès le 3e échec d'affilée.
     */
    private function enregistrerEchec(Bibliotheque $pair): void
    {
        $pair->echecs_consecutifs = ($pair->echecs_consecutifs ?? 0) + 1;

        if ($pair->echecs_consecutifs >= 3) {
            $pair->etat = 'hors_ligne';
        }

        $pair->save();
        $this->warn("Pair {$pair->identifiant} : échec ({$pair->echecs_consecutifs}).");
    }

    /**
     * Relève `GET /textes-bannis` avec le jeton réseau Bearer et insère les nouveaux bannissements en statut `en_attente` (validation humaine dans Filament, story A7).
     */
    private function releverTextesBannis(Bibliotheque $pair, string $baseUrl, string $networkToken): void
    {
        try {
            $response = Http::connectTimeout(2)
                ->timeout(2)
                ->acceptJson()
                ->withToken($networkToken)
                ->get($baseUrl.'/textes-bannis');

            if (! $response->successful()) {
                return;
            }

            $data = $response->json();
            if (! is_array($data) || ! isset($data['elements']) || ! is_array($data['elements'])) {
                return;
            }

            foreach ($data['elements'] as $item) {
                if (
                    ! is_array($item)
                    || ! isset($item['texte'], $item['empreinte'])
                    || ! is_string($item['texte'])
                    || ! is_string($item['empreinte'])
                    || $item['texte'] === ''
                    || $item['empreinte'] === ''
                ) {
                    continue;
                }

                if (TexteBanni::where('empreinte', $item['empreinte'])->exists()) {
                    continue;
                }

                $banniLe = now();
                if (isset($item['banni_le']) && is_string($item['banni_le'])) {
                    try {
                        $banniLe = Carbon::parse($item['banni_le']);
                    } catch (\Throwable) {
                        $banniLe = now();
                    }
                }

                TexteBanni::create([
                    'texte' => $item['texte'],
                    'empreinte' => $item['empreinte'],
                    'motif' => isset($item['motif']) && is_string($item['motif']) ? $item['motif'] : null,
                    'origine' => 'pair',
                    'statut' => 'en_attente',
                    'banni_le' => $banniLe,
                ]);
            }
        } catch (\Throwable) {
            // Erreur réseau lors du relevé des textes bannis, ignorée sans bloquer la suite
        }
    }
}
