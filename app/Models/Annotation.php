<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Annotation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'bibliotheque',
        'adresse',
        'contenu',
        'est_publique',
        'masquee',
        'a_convertir',
    ];

    protected function casts(): array
    {
        return [
            'est_publique' => 'boolean',
            'masquee' => 'boolean',
            'a_convertir' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
