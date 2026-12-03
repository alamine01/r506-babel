<?php

namespace Database\Seeders;

use App\Models\Bibliotheque;
use App\Services\BabelService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(BabelService $babelService): void
    {
        Bibliotheque::updateOrCreate(
            ['identifiant' => (string) config('babel_app.identifiant')],
            [
                'nom' => (string) config('babel_app.nom'),
                'description' => (string) (config('babel_app.description') ?? ''),
                'url_api' => rtrim((string) config('app.url'), '/').'/api/v1',
                'application_web' => config('babel_app.application_web'),
                'est_locale' => true,
                'etat' => 'en_ligne',
                'echecs_consecutifs' => 0,
                'empreinte_cle' => $babelService->empreinte(),
                'dernier_contact_le' => now(),
                'cle_changee_le' => null,
            ]
        );

        $this->call(AdminSeeder::class);
    }
}
