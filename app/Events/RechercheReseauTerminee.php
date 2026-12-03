<?php

declare(strict_types=1);

/**
 * Événement WebSocket Laravel Reverb diffusé une seule fois lorsque tous les pairs interrogés ont terminé (story V15).
 * Permet à l'application Angular d'afficher le bilan final (« X pairs sur Y ont répondu ») et de fermer l'écoute du canal.
 * Point clé oral : `ont_repondu` compte uniquement les pairs au statut `trouve` ; `absents` regroupe hors-ligne, occupés et sans réponse.
 */

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Événement temps réel conforme au schéma OpenAPI `EvenementTerminee`.
 */
class RechercheReseauTerminee implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array<int, string>  $absents
     */
    public function __construct(
        public readonly string $identifiant,
        public readonly int $interroges,
        public readonly int $ontRepondu,
        public readonly array $absents,
    ) {}

    /**
     * Diffuse sur le canal public `recherche-reseau.{identifiant}` correspondant à la recherche terminée.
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
     * Fixe le nom d'événement exact du contrat (`echo.channel(...).listen('.terminee', ...)`).
     */
    public function broadcastAs(): string
    {
        return 'terminee';
    }

    /**
     * Retourne le bilan final strictement conforme au contrat (`identifiant`, `interroges`, `ont_repondu`, `absents`).
     *
     * @return array{identifiant: string, interroges: int, ont_repondu: int, absents: array<int, string>}
     */
    public function broadcastWith(): array
    {
        return [
            'identifiant' => $this->identifiant,
            'interroges' => $this->interroges,
            'ont_repondu' => $this->ontRepondu,
            'absents' => array_values($this->absents),
        ];
    }
}
