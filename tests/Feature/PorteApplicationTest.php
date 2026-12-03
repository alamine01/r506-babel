<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Annotation;
use App\Models\Bibliotheque;
use App\Models\LienCourt;
use App\Models\User;
use App\Services\BabelService;
use App\Services\ParametresBibliothequeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PorteApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_app_infos_renvoie_temps_reel_reverb(): void
    {
        $response = $this->getJson('/api/v1/app/infos');

        $response->assertStatus(200)
            ->assertJsonPath('temps_reel.protocole', 'pusher')
            ->assertJsonPath('temps_reel.cle', config('broadcasting.connections.reverb.key'))
            ->assertJsonPath('temps_reel.hote', config('broadcasting.connections.reverb.options.host'))
            ->assertJsonPath('temps_reel.port', 8080)
            ->assertJsonPath('temps_reel.tls', false);
    }

    public function test_inscription_fermee_renvoie_403(): void
    {
        app(ParametresBibliothequeService::class)->mettreAJour(
            'Ma Bibliothèque',
            'Description',
            false,
        );

        $this->postJson('/api/v1/app/auth/inscription', [
            'pseudo' => 'nouveau',
            'email' => 'nouveau@babel.local',
            'mot_de_passe' => 'secret1234',
        ])->assertStatus(403)
            ->assertJsonPath('erreurs.0.code', 'ERR_REGISTRATION_CLOSED');
    }

    public function test_compte_suspendu_renvoie_403_a_la_connexion(): void
    {
        User::create([
            'pseudo' => 'banni',
            'name' => 'banni',
            'email' => 'banni@babel.local',
            'password' => Hash::make('secret1234'),
            'role' => 'membre',
            'suspendu' => true,
        ]);

        $this->postJson('/api/v1/app/auth/connexion', [
            'email' => 'banni@babel.local',
            'mot_de_passe' => 'secret1234',
        ])->assertStatus(403)
            ->assertJsonPath('erreurs.0.code', 'ERR_ACCOUNT_SUSPENDED');
    }

    public function test_marque_pages_doublon_renvoie_409(): void
    {
        $user = User::factory()->create(['pseudo' => 'lecteur']);
        $token = $user->createToken('test')->plainTextToken;
        $biblio = (string) config('babel_app.identifiant');

        $this->withToken($token)->postJson('/api/v1/app/moi/marque-pages', [
            'bibliotheque' => $biblio,
            'adresse' => '0-w1-s1-v1:1',
            'titre' => 'Page une',
        ])->assertStatus(201);

        $this->withToken($token)->postJson('/api/v1/app/moi/marque-pages', [
            'bibliotheque' => $biblio,
            'adresse' => '0-w1-s1-v1:1',
            'titre' => 'Doublon',
        ])->assertStatus(409)
            ->assertJsonPath('erreurs.0.code', 'ERR_ALREADY_EXISTS');
    }

    public function test_collections_creation_ajout_et_reordonnancement(): void
    {
        $user = User::factory()->create(['pseudo' => 'archiviste']);
        $token = $user->createToken('test')->plainTextToken;
        $biblio = (string) config('babel_app.identifiant');

        $colRes = $this->withToken($token)->postJson('/api/v1/app/moi/collections', [
            'nom' => 'Mes trouvailles',
            'description' => '',
            'est_publique' => true,
        ]);
        $colRes->assertStatus(201)->assertJsonPath('description', '');
        $colId = $colRes->json('id');

        $this->withToken($token)->postJson("/api/v1/app/moi/collections/{$colId}/pages", [
            'bibliotheque' => $biblio,
            'adresse' => '0-w1-s1-v1:1',
        ])->assertStatus(200);

        $this->withToken($token)->postJson("/api/v1/app/moi/collections/{$colId}/pages", [
            'bibliotheque' => $biblio,
            'adresse' => '0-w1-s1-v1:2',
        ])->assertStatus(200);

        $reordered = $this->withToken($token)->putJson("/api/v1/app/moi/collections/{$colId}/pages", [
            'pages' => [
                ['bibliotheque' => $biblio, 'adresse' => '0-w1-s1-v1:2'],
                ['bibliotheque' => $biblio, 'adresse' => '0-w1-s1-v1:1'],
            ],
        ]);

        $reordered->assertStatus(200)
            ->assertJsonPath('pages.0.position', 1)
            ->assertJsonPath('pages.0.adresse', '0-w1-s1-v1:2')
            ->assertJsonPath('pages.1.position', 2)
            ->assertJsonPath('pages.1.adresse', '0-w1-s1-v1:1');
    }

    public function test_annotations_masquees_invisibles_aux_visiteurs(): void
    {
        $auteur = User::factory()->create(['pseudo' => 'auteur']);
        $tokenAuteur = $auteur->createToken('test')->plainTextToken;
        $biblio = (string) config('babel_app.identifiant');

        $annVisible = Annotation::create([
            'user_id' => $auteur->id,
            'bibliotheque' => $biblio,
            'adresse' => '0-w1-s1-v1:1',
            'contenu' => 'Note publique visible',
            'est_publique' => true,
            'masquee' => false,
            'a_convertir' => false,
        ]);

        Annotation::create([
            'user_id' => $auteur->id,
            'bibliotheque' => $biblio,
            'adresse' => '0-w1-s1-v1:1',
            'contenu' => 'Note masquée par modération',
            'est_publique' => true,
            'masquee' => true,
            'a_convertir' => false,
        ]);

        // Un visiteur ne voit que l'annotation non masquée
        $this->getJson('/api/v1/app/pages/0-w1-s1-v1:1')
            ->assertStatus(200)
            ->assertJsonCount(1, 'annotations')
            ->assertJsonPath('annotations.0.id', (string) $annVisible->id);

        // L'auteur connecté voit ses deux annotations dont celle marquée masquee=true
        $this->withToken($tokenAuteur)
            ->getJson('/api/v1/app/pages/0-w1-s1-v1:1')
            ->assertStatus(200)
            ->assertJsonCount(2, 'annotations');
    }

    public function test_vote_positif_negatif_et_annulation(): void
    {
        $user = User::factory()->create(['pseudo' => 'votant']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->putJson('/api/v1/app/pages/0-w1-s1-v1:1/vote', ['valeur' => 1])
            ->assertStatus(200)
            ->assertJson(['score' => 1, 'mon_vote' => 1]);

        $this->withToken($token)->putJson('/api/v1/app/pages/0-w1-s1-v1:1/vote', ['valeur' => -1])
            ->assertStatus(200)
            ->assertJson(['score' => -1, 'mon_vote' => -1]);

        $this->withToken($token)->deleteJson('/api/v1/app/pages/0-w1-s1-v1:1/vote')
            ->assertStatus(200)
            ->assertJson(['score' => 0, 'mon_vote' => null]);
    }

    public function test_liens_courts_passage_invalide_422_et_expiration_410(): void
    {
        $biblio = (string) config('babel_app.identifiant');
        $textePage = app(BabelService::class)->lire('0-w1-s1-v1:1');
        $extraitValide = substr($textePage, 10, 12);

        // Passage absent de la page -> 422
        $this->postJson('/api/v1/app/liens-courts', [
            'cible' => [
                'type' => 'adresse',
                'bibliotheque' => $biblio,
                'adresse' => '0-w1-s1-v1:1',
                'niveau' => 'page',
            ],
            'passage' => 'CECI N EXISTE PAS DANS LA PAGE 999',
        ])->assertStatus(422)
            ->assertJsonPath('erreurs.0.code', 'ERR_INVALID_PARAMETER')
            ->assertJsonPath('erreurs.0.champ', 'passage');

        // Passage valide -> 201 puis ouverture 200
        $created = $this->postJson('/api/v1/app/liens-courts', [
            'cible' => [
                'type' => 'adresse',
                'bibliotheque' => $biblio,
                'adresse' => '0-w1-s1-v1:1',
                'niveau' => 'page',
            ],
            'passage' => $extraitValide,
        ]);
        $created->assertStatus(201)->assertJsonPath('passage', $extraitValide);
        $slug = $created->json('slug');

        $this->getJson("/api/v1/app/liens-courts/{$slug}")
            ->assertStatus(200)
            ->assertJsonPath('passage', $extraitValide)
            ->assertJsonPath('cible.adresse_a_ouvrir', '0-w1-s1-v1:1');

        // Lien expiré -> 410
        $lienExpire = LienCourt::create([
            'slug' => 'exp1234',
            'user_id' => null,
            'type_cible' => 'adresse',
            'bibliotheque' => $biblio,
            'adresse' => '0-w1-s1-v1:1',
            'niveau' => 'page',
            'passage' => null,
            'visites' => 0,
            'masque' => false,
            'expire_le' => now()->subHour(),
        ]);

        $this->getJson('/api/v1/app/liens-courts/'.$lienExpire->slug)
            ->assertStatus(410)
            ->assertJsonPath('erreurs.0.code', 'ERR_SHORT_LINK_EXPIRED');
    }

    public function test_signalements_creation_et_liste_membre(): void
    {
        $user = User::factory()->create(['pseudo' => 'vigilant']);
        $token = $user->createToken('test')->plainTextToken;
        $biblio = (string) config('babel_app.identifiant');

        $ann = Annotation::create([
            'user_id' => $user->id,
            'bibliotheque' => $biblio,
            'adresse' => '0-w1-s1-v1:1',
            'contenu' => 'Contenu signalé',
            'est_publique' => true,
            'masquee' => false,
            'a_convertir' => false,
        ]);

        $this->withToken($token)->postJson('/api/v1/app/signalements', [
            'cible' => ['type' => 'annotation', 'id' => (string) $ann->id],
            'motif' => 'Contenu inapproprié',
        ])->assertStatus(201)
            ->assertJsonPath('statut', 'en_attente');

        $this->withToken($token)->getJson('/api/v1/app/moi/signalements')
            ->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('elements.0.motif', 'Contenu inapproprié');
    }

    public function test_export_et_import_avec_conversion_adresses_distantes(): void
    {
        Http::preventStrayRequests();

        $user = User::factory()->create(['pseudo' => 'voyageur']);
        $token = $user->createToken('test')->plainTextToken;
        $biblioLocale = (string) config('babel_app.identifiant');
        $babelService = app(BabelService::class);

        $textePageCible = $babelService->lire('0-w1-s1-v1:5');

        Bibliotheque::create([
            'identifiant' => 'pair-alexandrie',
            'nom' => 'Alexandrie',
            'description' => 'Pair distant',
            'url_api' => 'https://alexandrie.test/api/v1',
            'application_web' => 'https://alexandrie.test',
            'est_locale' => false,
            'etat' => 'en_ligne',
            'echecs_consecutifs' => 0,
        ]);

        Http::fake([
            'https://alexandrie.test/api/v1/lectures' => Http::response([
                'bibliotheque' => 'pair-alexandrie',
                'elements' => [
                    [
                        'adresse' => 'z9-w2-s3-v4:10',
                        'texte' => $textePageCible,
                        'erreurs' => null,
                    ],
                ],
            ], 200),
        ]);

        // Export JSON
        $this->withToken($token)->getJson('/api/v1/app/moi/export')
            ->assertStatus(200)
            ->assertJsonPath('format', 'babel-export/v1');

        // Format invalide -> 422
        $this->withToken($token)->postJson('/api/v1/app/moi/import', [
            'format' => 'mauvais-format',
        ])->assertStatus(422)
            ->assertJsonPath('erreurs.0.code', 'ERR_INVALID_IMPORT');

        // Import babel-export/v1 contenant une adresse d'une autre bibliothèque -> déclenche ConvertirAdressesImporteesJob (sync en test)
        $importRes = $this->withToken($token)->postJson('/api/v1/app/moi/import', [
            'format' => 'babel-export/v1',
            'marque_pages' => [
                [
                    'bibliotheque' => 'pair-alexandrie',
                    'adresse' => 'z9-w2-s3-v4:10',
                    'titre' => 'Page migrée',
                ],
            ],
            'collections' => [
                [
                    'nom' => 'Collection migrée',
                    'description' => '',
                    'est_publique' => true,
                    'pages' => [
                        [
                            'position' => 1,
                            'bibliotheque' => 'pair-alexandrie',
                            'adresse' => 'z9-w2-s3-v4:10',
                        ],
                    ],
                ],
            ],
            'annotations' => [
                [
                    'bibliotheque' => 'pair-alexandrie',
                    'adresse' => 'z9-w2-s3-v4:10',
                    'contenu' => 'Annotation migrée',
                    'est_publique' => false,
                ],
            ],
        ]);

        $importRes->assertStatus(200)
            ->assertJsonPath('importes.marque_pages', 1)
            ->assertJsonPath('importes.collections', 1)
            ->assertJsonPath('importes.annotations', 1)
            ->assertJsonPath('a_convertir', 3);

        // Vérifier que le job a bien converti les 3 éléments vers l'adresse locale exacte
        $this->assertDatabaseHas('marque_pages', [
            'user_id' => $user->id,
            'bibliotheque' => $biblioLocale,
            'adresse' => '0-w1-s1-v1:5',
            'a_convertir' => false,
        ]);

        $this->assertDatabaseHas('collection_pages', [
            'bibliotheque' => $biblioLocale,
            'adresse' => '0-w1-s1-v1:5',
            'a_convertir' => false,
        ]);

        $this->assertDatabaseHas('annotations', [
            'user_id' => $user->id,
            'bibliotheque' => $biblioLocale,
            'adresse' => '0-w1-s1-v1:5',
            'a_convertir' => false,
        ]);

        $etat = $this->withToken($token)->getJson('/api/v1/app/moi/import');
        $etat->assertStatus(200)
            ->assertJsonPath('a_convertir', 0);
        $this->assertNotNull($etat->json('derniere_tentative_le'));
    }
}
