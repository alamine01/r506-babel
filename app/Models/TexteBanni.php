<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TexteBanni extends Model
{
    use HasFactory;

    protected $table = 'textes_bannis';

    protected $fillable = [
        'texte',
        'empreinte',
        'motif',
        'origine',
        'statut',
        'banni_le',
    ];

    protected function casts(): array
    {
        return [
            'banni_le' => 'datetime',
        ];
    }
}
