<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_seeder_cree_administrateur_par_defaut(): void
    {
        $admin = User::where('email', 'admin@babel.local')->first();

        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->pseudo);
        $this->assertSame('admin', $admin->role);
        $this->assertFalse($admin->suspendu);
        $this->assertTrue(Hash::check('Admin1234!', $admin->password));
    }

    public function test_visiteur_est_redirige_vers_login_admin(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_membre_ne_peut_pas_acceder_au_panneau_admin(): void
    {
        $membre = User::factory()->create([
            'pseudo' => 'simplemembre',
            'role' => 'membre',
            'suspendu' => false,
        ]);

        $this->actingAs($membre)->get('/admin')->assertStatus(403);
    }

    public function test_admin_suspendu_ne_peut_pas_acceder_au_panneau_admin(): void
    {
        $adminSuspendu = User::factory()->create([
            'pseudo' => 'adminsuspendu',
            'role' => 'admin',
            'suspendu' => true,
        ]);

        $this->actingAs($adminSuspendu)->get('/admin')->assertStatus(403);
    }

    public function test_admin_accede_au_panneau_et_a_toutes_les_ressources(): void
    {
        $admin = User::where('email', 'admin@babel.local')->firstOrFail();

        $this->actingAs($admin)->get('/admin')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/users')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/signalements')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/texte-bannis')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/bibliotheques')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/parametres-bibliotheque')->assertStatus(200);
    }
}
