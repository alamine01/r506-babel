<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ResultatRechercheReseau implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array{bibliotheque: string, statut: string, adresse: ?string, texte_normalise: ?string, recu_le: string}  $resultat
     */
    public function __construct(
        public readonly string $identifiant,
        public readonly array $resultat,
    ) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('recherche-reseau.'.$this->identifiant),
        ];
    }

    public function broadcastAs(): string
    {
        return 'resultat';
    }

    /**
     * @return array{identifiant: string, resultat: array{bibliotheque: string, statut: string, adresse: ?string, texte_normalise: ?string, recu_le: string}}
     */
    public function broadcastWith(): array
    {
        return [
            'identifiant' => $this->identifiant,
            'resultat' => [
                'bibliotheque' => $this->resultat['bibliotheque'],
                'statut' => $this->resultat['statut'],
                'adresse' => $this->resultat['adresse'],
                'texte_normalise' => $this->resultat['texte_normalise'],
                'recu_le' => $this->resultat['recu_le'],
            ],
        ];
    }
}
