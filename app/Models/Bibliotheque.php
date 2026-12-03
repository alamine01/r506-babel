<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bibliotheque extends Model
{
    use HasFactory;

    protected $fillable = [
        'identifiant',
        'nom',
        'description',
        'url_api',
        'application_web',
        'est_locale',
        'etat',
        'echecs_consecutifs',
        'empreinte_cle',
        'dernier_contact_le',
        'cle_changee_le',
    ];

    protected function casts(): array
    {
        return [
            'est_locale' => 'boolean',
            'echecs_consecutifs' => 'integer',
            'dernier_contact_le' => 'datetime',
            'cle_changee_le' => 'datetime',
        ];
    }
}
