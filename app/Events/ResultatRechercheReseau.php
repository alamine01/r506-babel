<?php

declare(strict_types=1);

/**
 * Événement WebSocket Laravel Reverb diffusé dès qu'un pair répond (ou échoue) lors d'une recherche réseau (story V15).
 * Implémente `ShouldBroadcastNow` pour une diffusion immédiate sans repasser par une file d'attente supplémentaire.
 * Point clé oral : canal public `recherche-reseau.{uuid}` (l'UUID v4 fait office de capacité non devinable), nom d'événement `.resultat`.
 */

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Événement temps réel conforme au schéma OpenAPI `EvenementResultat`.
 */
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
     * Retourne le canal public Pusher/Reverb sur lequel Angular s'est abonné avant de lancer la recherche.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('recherche-reseau.'.$this->identifiant),
        ];
    }

    /**
     * Fixe le nom d'événement exact du contrat (`echo.channel(...).listen('.resultat', ...)`).
     */
    public function broadcastAs(): string
    {
        return 'resultat';
    }

    /**
     * Formate strictement la charge utile JSON pour garantir l'absence de champs superflus (`additionalProperties: false`).
     *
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
