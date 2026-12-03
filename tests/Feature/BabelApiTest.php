<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BabelApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_identite_renvoie_le_contrat(): void
    {
        $response = $this->getJson('/api/v1/identite');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'identifiant',
                'nom',
                'description',
                'empreinte_cle',
                'algorithme',
                'contrat',
                'application_web',
            ])
            ->assertJson([
                'identifiant' => config('babel_app.identifiant'),
                'algorithme' => 'babel-moteur/v1',
                'contrat' => '1.1.0',
            ]);
    }

    public function test_lire_page_valide(): void
    {
        $response = $this->getJson('/api/v1/pages/0-w1-s1-v1:1');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'bibliotheque',
                'adresse',
                'texte',
            ]);

        $this->assertSame(3200, strlen($response->json('texte')));
    }

    public function test_lire_page_hors_limites_renvoie_404(): void
    {
        $response = $this->getJson('/api/v1/pages/0-w9-s1-v1:1');

        $response->assertStatus(404)
            ->assertJsonStructure([
                'erreurs' => [
                    '*' => ['code', 'champ', 'message'],
                ],
            ]);

        $this->assertSame('ERR_OUT_OF_BOUNDS', $response->json('erreurs.0.code'));
    }

    public function test_lire_page_syntaxe_invalide_renvoie_422(): void
    {
        $response = $this->getJson('/api/v1/pages/ABC-w1-s1-v1:1');

        $response->assertStatus(422)
            ->assertJsonStructure([
                'erreurs' => [
                    '*' => ['code', 'champ', 'message'],
                ],
            ]);

        $this->assertSame('ERR_INVALID_HEX_CHARS', $response->json('erreurs.0.code'));
    }

    public function test_chercher_texte(): void
    {
        $response = $this->postJson('/api/v1/recherches', [
            'texte' => "Où est passé l'été ?",
            'mode' => 'exact',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'bibliotheque',
                'texte_normalise',
                'mode',
                'adresse',
            ]);

        $this->assertSame('ou est passe l ete', $response->json('texte_normalise'));

        // Vérifier que la page retournée contient bien le texte
        $pageResponse = $this->getJson('/api/v1/pages/'.$response->json('adresse'));
        $pageResponse->assertStatus(200);
        $this->assertStringContainsString('ou est passe l ete', $pageResponse->json('texte'));
    }

    public function test_app_hasard(): void
    {
        $response = $this->getJson('/api/v1/app/hasard');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'bibliotheque',
                'adresse',
                'adresse_livre',
                'texte',
                'score',
                'mon_vote',
                'marque_page',
                'annotations',
            ]);

        $this->assertSame(3200, strlen($response->json('texte')));
    }

    public function test_app_infos(): void
    {
        $response = $this->getJson('/api/v1/app/infos');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'identifiant',
                'nom',
                'description',
                'empreinte_cle',
                'algorithme',
                'contrat',
                'application_web',
                'inscriptions_ouvertes',
                'constantes' => [
                    'alphabet',
                    'longueur_page',
                    'murs',
                    'etageres',
                    'volumes',
                    'pages',
                    'longueur_max_hexagone',
                    'dernier_hexagone',
                ],
                'limites',
                'reseau',
                'temps_reel',
            ]);
    }

    public function test_inscription_et_profil_membre(): void
    {
        $response = $this->postJson('/api/v1/app/auth/inscription', [
            'pseudo' => 'borges',
            'email' => 'borges@babel.org',
            'mot_de_passe' => 'secret1234',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'jeton',
                'utilisateur' => ['id', 'pseudo', 'email', 'role', 'cree_le'],
            ]);

        $token = $response->json('jeton');

        $moiResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/app/moi');

        $moiResponse->assertStatus(200)
            ->assertJson([
                'pseudo' => 'borges',
                'email' => 'borges@babel.org',
            ]);
    }
}
