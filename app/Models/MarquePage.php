<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarquePage extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'bibliotheque',
        'adresse',
        'empreinte_livre',
        'titre',
        'a_convertir',
    ];

    protected function casts(): array
    {
        return [
            'a_convertir' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
