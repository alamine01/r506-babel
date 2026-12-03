<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\RechercheReseauTerminee;
use App\Events\ResultatRechercheReseau;
use App\Models\Bibliotheque;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class RechercheReseauEtTachesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_recherche_reseau_parallele_diffuse_evenements_et_met_a_jour_le_cache(): void
    {
        Http::preventStrayRequests();

        $pairOk = Bibliotheque::create([
            'identifiant' => 'pair-ok',
            'nom' => 'Pair OK',
            'description' => '',
            'url_api' => 'https://pair-ok.test/api/v1',
            'est_locale' => false,
            'etat' => 'en_ligne',
            'echecs_consecutifs' => 1,
        ]);

        $pairOccupe = Bibliotheque::create([
            'identifiant' => 'pair-occupe',
            'nom' => 'Pair Occupé',
            'description' => '',
            'url_api' => 'https://pair-occupe.test/api/v1',
            'est_locale' => false,
            'etat' => 'en_ligne',
            'echecs_consecutifs' => 0,
        ]);

        $pairKo = Bibliotheque::create([
            'identifiant' => 'pair-ko',
            'nom' => 'Pair KO',
            'description' => '',
            'url_api' => 'https://pair-ko.test/api/v1',
            'est_locale' => false,
            'etat' => 'en_ligne',
            'echecs_consecutifs' => 0,
        ]);

        Bibliotheque::create([
            'identifiant' => 'pair-hors-ligne',
            'nom' => 'Pair Hors Ligne',
            'description' => '',
            'url_api' => 'https://pair-hl.test/api/v1',
            'est_locale' => false,
            'etat' => 'hors_ligne',
            'echecs_consecutifs' => 3,
        ]);

        Http::fake([
            'https://pair-ok.test/api/v1/recherches' => Http::response([
                'bibliotheque' => 'pair-ok',
                'texte_normalise' => 'bonjour babel',
                'mode' => 'exact',
                'adresse' => '1a-w1-s1-v1:1',
            ], 200),
            'https://pair-occupe.test/api/v1/recherches' => Http::response([
                'erreurs' => [['code' => 'ERR_TOO_MANY_REQUESTS', 'champ' => null, 'message' => 'Trop de requêtes']],
            ], 429),
            'https://pair-ko.test/api/v1/recherches' => Http::response([], 500),
        ]);

        Event::fake([
            ResultatRechercheReseau::class,
            RechercheReseauTerminee::class,
        ]);

        $uuid = (string) Str::uuid();

        // UUID invalide -> 422
        $this->postJson('/api/v1/app/recherches-reseau', [
            'identifiant' => 'pas-un-uuid',
            'texte' => 'Bonjour Babel',
            'mode' => 'exact',
        ])->assertStatus(422)
            ->assertJsonPath('erreurs.0.code', 'ERR_INVALID_PARAMETER');

        // Lancement valide -> 202
        $res = $this->postJson('/api/v1/app/recherches-reseau', [
            'identifiant' => $uuid,
            'texte' => 'Bonjour Babel !',
            'mode' => 'exact',
        ]);

        $res->assertStatus(202)
            ->assertJsonPath('identifiant', $uuid)
            ->assertJsonPath('texte_normalise', 'bonjour babel')
            ->assertJsonPath('canal', 'recherche-reseau.'.$uuid)
            ->assertJsonPath('absents', ['pair-hors-ligne']);

        // Doublon UUID -> 409 ERR_ALREADY_EXISTS
        $this->postJson('/api/v1/app/recherches-reseau', [
            'identifiant' => $uuid,
            'texte' => 'Bonjour Babel',
            'mode' => 'exact',
        ])->assertStatus(409)
            ->assertJsonPath('erreurs.0.code', 'ERR_ALREADY_EXISTS');

        // Vérification des événements WebSocket
        Event::assertDispatched(ResultatRechercheReseau::class, 3);
        Event::assertDispatched(ResultatRechercheReseau::class, function (ResultatRechercheReseau $event) use ($uuid): bool {
            $payload = $event->broadcastWith();

            return $event->broadcastAs() === 'resultat'
                && $event->broadcastOn()[0]->name === 'recherche-reseau.'.$uuid
                && $payload['identifiant'] === $uuid
                && $payload['resultat']['bibliotheque'] === 'pair-ok'
                && $payload['resultat']['statut'] === 'trouve'
                && $payload['resultat']['adresse'] === '1a-w1-s1-v1:1';
        });

        Event::assertDispatched(RechercheReseauTerminee::class, 1);
        Event::assertDispatched(RechercheReseauTerminee::class, function (RechercheReseauTerminee $event) use ($uuid): bool {
            $payload = $event->broadcastWith();

            return $event->broadcastAs() === 'terminee'
                && $event->broadcastOn()[0]->name === 'recherche-reseau.'.$uuid
                && $payload['identifiant'] === $uuid
                && $payload['interroges'] === 3
                && $payload['ont_repondu'] === 1
                && in_array('pair-hors-ligne', $payload['absents'], true)
                && in_array('pair-occupe', $payload['absents'], true)
                && in_array('pair-ko', $payload['absents'], true);
        });

        // Vérification de l'état en cache via GET
        $etat = $this->getJson("/api/v1/app/recherches-reseau/{$uuid}");
        $etat->assertStatus(200)
            ->assertJsonPath('etat', 'terminee')
            ->assertJsonCount(3, 'resultats');

        // Vérification des compteurs d'échecs
        $this->assertSame(0, $pairOk->fresh()->echecs_consecutifs);
        $this->assertSame(0, $pairOccupe->fresh()->echecs_consecutifs);
        $this->assertSame(1, $pairKo->fresh()->echecs_consecutifs);
    }

    public function test_commande_verifier_pairs_detecte_changement_cle_pannes_et_textes_bannis(): void
    {
        Http::preventStrayRequests();

        $pairActif = Bibliotheque::create([
            'identifiant' => 'pair-actif',
            'nom' => 'Ancien Nom',
            'description' => '',
            'url_api' => 'https://pair-actif.test/api/v1',
            'est_locale' => false,
            'etat' => 'inconnu',
            'echecs_consecutifs' => 2,
            'empreinte_cle' => str_repeat('a', 64),
        ]);

        $pairMort = Bibliotheque::create([
            'identifiant' => 'pair-mort',
            'nom' => 'Pair Mort',
            'description' => '',
            'url_api' => 'https://pair-mort.test/api/v1',
            'est_locale' => false,
            'etat' => 'en_ligne',
            'echecs_consecutifs' => 2,
        ]);

        $empreinteTexte = hash('sha256', 'expression interdite pair');

        Http::fake([
            'https://pair-actif.test/api/v1/identite' => Http::response([
                'identifiant' => 'pair-actif',
                'nom' => 'Nouveau Nom',
                'description' => 'Description distante',
                'empreinte_cle' => str_repeat('b', 64),
                'algorithme' => 'babel-moteur/v1',
                'contrat' => '1.1.0',
                'application_web' => 'https://pair-actif.test',
            ], 200),
            'https://pair-actif.test/api/v1/textes-bannis' => Http::response([
                'elements' => [
                    [
                        'texte' => 'expression interdite pair',
                        'empreinte' => $empreinteTexte,
                        'motif' => 'Partagé par le pair',
                        'banni_le' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
            'https://pair-mort.test/api/v1/identite' => Http::response([], 503),
        ]);

        $this->artisan('babel:verifier-pairs')->assertExitCode(0);

        $pairActif->refresh();
        $this->assertSame('en_ligne', $pairActif->etat);
        $this->assertSame(0, $pairActif->echecs_consecutifs);
        $this->assertSame(str_repeat('b', 64), $pairActif->empreinte_cle);
        $this->assertNotNull($pairActif->dernier_contact_le);
        $this->assertNotNull($pairActif->cle_changee_le);

        $pairMort->refresh();
        $this->assertSame('hors_ligne', $pairMort->etat);
        $this->assertSame(3, $pairMort->echecs_consecutifs);

        $this->assertDatabaseHas('textes_bannis', [
            'texte' => 'expression interdite pair',
            'empreinte' => $empreinteTexte,
            'origine' => 'pair',
            'statut' => 'en_attente',
        ]);

        // Deuxième exécution : pas de doublon de texte banni
        $this->artisan('babel:verifier-pairs')->assertExitCode(0);
        $this->assertDatabaseCount('textes_bannis', 1);
    }
}
