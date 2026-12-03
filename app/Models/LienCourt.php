<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LienCourt extends Model
{
    use HasFactory;

    protected $table = 'liens_courts';

    protected $fillable = [
        'slug',
        'user_id',
        'type_cible',
        'bibliotheque',
        'adresse',
        'niveau',
        'collection_id',
        'passage',
        'visites',
        'masque',
        'expire_le',
    ];

    protected function casts(): array
    {
        return [
            'visites' => 'integer',
            'masque' => 'boolean',
            'expire_le' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }
}
