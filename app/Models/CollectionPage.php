<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionPage extends Model
{
    use HasFactory;

    protected $fillable = [
        'collection_id',
        'position',
        'bibliotheque',
        'adresse',
        'a_convertir',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'a_convertir' => 'boolean',
        ];
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }
}
