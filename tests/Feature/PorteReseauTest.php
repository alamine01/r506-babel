<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\CollectionPage;
use App\Models\TexteBanni;
use App\Models\User;
use App\Models\Vote;
use App\Services\BabelService;
use App\Services\ParametresBibliothequeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PorteReseauTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_identite_reflete_les_parametres_dynamiques(): void
    {
        app(ParametresBibliothequeService::class)->mettreAJour(
            'Bibliothèque de Béziers',
            'Une bibliothèque infinie',
            true,
        );

        $response = $this->getJson('/api/v1/identite');

        $response->assertStatus(200)
            ->assertJson([
                'identifiant' => config('babel_app.identifiant'),
                'nom' => 'Bibliothèque de Béziers',
                'description' => 'Une bibliothèque infinie',
                'algorithme' => 'babel-moteur/v1',
                'contrat' => '1.1.0',
            ]);
    }

    public function test_lectures_en_lot_traite_adresses_valides_et_invalides(): void
    {
        $response = $this->postJson('/api/v1/lectures', [
            'adresses' => ['0-w1-s1-v1:1', '0-w9-s1-v1:1'],
        ]);

        $response->assertStatus(200)
            ->assertJsonCount(2, 'elements')
            ->assertJsonPath('elements.0.adresse', '0-w1-s1-v1:1')
            ->assertJsonPath('elements.0.erreurs', null)
            ->assertJsonPath('elements.1.adresse', '0-w9-s1-v1:1')
            ->assertJsonPath('elements.1.texte', null)
            ->assertJsonPath('elements.1.erreurs.0.code', 'ERR_OUT_OF_BOUNDS');

        $this->assertSame(3200, strlen((string) $response->json('elements.0.texte')));
    }

    public function test_lectures_en_lot_refuse_liste_vide(): void
    {
        $response = $this->postJson('/api/v1/lectures', [
            'adresses' => [],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('erreurs.0.code', 'ERR_INVALID_PARAMETER')
            ->assertJsonPath('erreurs.0.champ', 'adresses');
    }

    public function test_recherche_reseau_porte_reseau_modes_et_erreurs(): void
    {
        $this->postJson('/api/v1/recherches', [
            'texte' => '',
            'mode' => 'exact',
        ])->assertStatus(422)->assertJsonPath('erreurs.0.code', 'ERR_EMPTY_QUERY');

        $this->postJson('/api/v1/recherches', [
            'texte' => 'bonjour',
            'mode' => 'invalide',
        ])->assertStatus(422)->assertJsonPath('erreurs.0.code', 'ERR_UNKNOWN_MODE');

        $this->postJson('/api/v1/recherches', [
            'texte' => 'bonjour',
            'mode' => 'page',
        ])->assertStatus(422)->assertJsonPath('erreurs.0.code', 'ERR_INVALID_PAGE_LENGTH');

        $bruit = $this->postJson('/api/v1/recherches', [
            'texte' => 'Cœur de Babel',
            'mode' => 'bruit',
        ]);

        $bruit->assertStatus(200)
            ->assertJsonPath('texte_normalise', 'coeur de babel')
            ->assertJsonPath('mode', 'bruit');
    }

    public function test_collections_publiques_et_detail_filtre_privees_masquees_et_bannies(): void
    {
        $user = User::factory()->create(['pseudo' => 'lecteur']);
        $biblio = (string) config('babel_app.identifiant');
        $babelService = app(BabelService::class);

        $adresseBannie = $babelService->chercher('mot interdit test', 'exact');
        TexteBanni::create([
            'texte' => 'mot interdit test',
            'empreinte' => hash('sha256', 'mot interdit test'),
            'motif' => 'Test modération',
            'origine' => 'locale',
            'statut' => 'applique',
            'banni_le' => now(),
        ]);

        $colPublique = Collection::create([
            'user_id' => $user->id,
            'nom' => 'Publique',
            'description' => 'Visible',
            'est_publique' => true,
            'masquee' => false,
        ]);

        CollectionPage::create([
            'collection_id' => $colPublique->id,
            'position' => 1,
            'bibliotheque' => $biblio,
            'adresse' => '0-w1-s1-v1:1',
            'a_convertir' => false,
        ]);

        CollectionPage::create([
            'collection_id' => $colPublique->id,
            'position' => 2,
            'bibliotheque' => $biblio,
            'adresse' => $adresseBannie,
            'a_convertir' => false,
        ]);

        $colPrivee = Collection::create([
            'user_id' => $user->id,
            'nom' => 'Privée',
            'description' => '',
            'est_publique' => false,
            'masquee' => false,
        ]);

        $colMasquee = Collection::create([
            'user_id' => $user->id,
            'nom' => 'Masquée',
            'description' => '',
            'est_publique' => true,
            'masquee' => true,
        ]);

        $this->getJson('/api/v1/collections')
            ->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('elements.0.id', (string) $colPublique->id)
            ->assertJsonPath('elements.0.nombre_pages', 1);

        $this->getJson('/api/v1/collections/'.$colPublique->id)
            ->assertStatus(200)
            ->assertJsonPath('nombre_pages', 1)
            ->assertJsonCount(1, 'pages');

        $this->getJson('/api/v1/collections/'.$colPrivee->id)->assertStatus(404);
        $this->getJson('/api/v1/collections/'.$colMasquee->id)->assertStatus(404);
    }

    public function test_pages_populaires_trie_par_score_et_exclut_bannies(): void
    {
        $user1 = User::factory()->create(['pseudo' => 'u1']);
        $user2 = User::factory()->create(['pseudo' => 'u2']);
        $biblio = (string) config('babel_app.identifiant');
        $babelService = app(BabelService::class);

        $adresseBannie = $babelService->chercher('texte exclu populaire', 'exact');
        TexteBanni::create([
            'texte' => 'texte exclu populaire',
            'empreinte' => hash('sha256', 'texte exclu populaire'),
            'motif' => 'Interdit',
            'origine' => 'locale',
            'statut' => 'applique',
            'banni_le' => now(),
        ]);

        Vote::create(['user_id' => $user1->id, 'bibliotheque' => $biblio, 'adresse' => '0-w1-s1-v1:1', 'valeur' => 1]);
        Vote::create(['user_id' => $user2->id, 'bibliotheque' => $biblio, 'adresse' => '0-w1-s1-v1:1', 'valeur' => 1]);
        Vote::create(['user_id' => $user1->id, 'bibliotheque' => $biblio, 'adresse' => '0-w1-s1-v1:2', 'valeur' => 1]);
        Vote::create(['user_id' => $user1->id, 'bibliotheque' => $biblio, 'adresse' => $adresseBannie, 'valeur' => 1]);

        $response = $this->getJson('/api/v1/pages-populaires');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'elements')
            ->assertJsonPath('elements.0.adresse', '0-w1-s1-v1:1')
            ->assertJsonPath('elements.0.score', 2)
            ->assertJsonPath('elements.1.adresse', '0-w1-s1-v1:2')
            ->assertJsonPath('elements.1.score', 1);
    }

    public function test_textes_bannis_exige_jeton_reseau_valide(): void
    {
        TexteBanni::create([
            'texte' => 'banni local',
            'empreinte' => hash('sha256', 'banni local'),
            'motif' => 'Motif local',
            'origine' => 'locale',
            'statut' => 'applique',
            'banni_le' => now(),
        ]);

        TexteBanni::create([
            'texte' => 'banni pair',
            'empreinte' => hash('sha256', 'banni pair'),
            'motif' => 'Origine pair',
            'origine' => 'pair',
            'statut' => 'applique',
            'banni_le' => now(),
        ]);

        // Sans jeton -> 401
        $this->getJson('/api/v1/textes-bannis')
            ->assertStatus(401)
            ->assertJsonPath('erreurs.0.code', 'ERR_INVALID_NETWORK_TOKEN');

        // Mauvais jeton -> 401
        $this->withHeader('Authorization', 'Bearer mauvais_jeton')
            ->getJson('/api/v1/textes-bannis')
            ->assertStatus(401)
            ->assertJsonPath('erreurs.0.code', 'ERR_INVALID_NETWORK_TOKEN');

        // Bon jeton -> 200 avec uniquement les textes locaux appliqués
        $token = (string) config('babel_app.network_token');
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/textes-bannis')
            ->assertStatus(200)
            ->assertJsonCount(1, 'elements')
            ->assertJsonPath('elements.0.texte', 'banni local')
            ->assertJsonPath('elements.0.empreinte', hash('sha256', 'banni local'));
    }
}
