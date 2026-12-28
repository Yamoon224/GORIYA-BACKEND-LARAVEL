<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CallSession',
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid'),
        new OA\Property(property: 'hostId', type: 'string', format: 'uuid'),
        new OA\Property(property: 'isHost', type: 'boolean', description: "L'utilisateur connecté est l'hôte (sinon invité)"),
        new OA\Property(property: 'hostName', type: 'string', nullable: true, description: 'Liste des sessions uniquement'),
        new OA\Property(property: 'title', type: 'string'),
        new OA\Property(property: 'roomSlug', type: 'string'),
        new OA\Property(property: 'scheduledAt', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'status', type: 'string', enum: ['SCHEDULED', 'ACTIVE', 'ENDED']),
        new OA\Property(property: 'recordingUrl', type: 'string', nullable: true),
        new OA\Property(property: 'endedAt', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'createdAt', type: 'string', format: 'date-time'),
    ]
)]
class CallSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewerId = $request->user()?->id;
        $this->resource->loadMissing(['host', 'guests', 'interview']);
        // Les noms des conviés ne sont montrés qu'aux personnes de la réunion :
        // la réponse est aussi servie à qui ne connaît que le code.
        $isMember = $viewerId === $this->host_id || $this->guests->contains('id', $viewerId);
        $attendees = $isMember
            ? collect([$this->host?->name])->merge($this->guests->pluck('name'))->filter()->values()->all()
            : [];

        return [
            'code' => $this->code,
            'waitingRoom' => (bool) $this->waiting_room,
            'locked' => (bool) $this->locked,
            'durationMinutes' => $this->durationMinutes(),
            'attendees' => $attendees,
            'id' => $this->id,
            'hostId' => $this->host_id,
            // Un invité (candidat convoqué) rejoint la session mais ne la clôture pas.
            'isHost' => $request->user()?->id === $this->host_id,
            'hostName' => $this->whenLoaded('host', fn () => $this->host?->name),
            'title' => $this->title,
            'roomSlug' => $this->room_slug,
            'scheduledAt' => $this->scheduled_at,
            'description' => $this->description,
            // Les adresses conviées ne regardent que l'organisateur.
            'invitees' => $request->user()?->id === $this->host_id ? ($this->invitees ?? []) : [],
            'status' => $this->status,
            'recordingUrl' => $this->recording_url,
            'endedAt' => $this->ended_at,
            'createdAt' => $this->created_at,
        ];
    }
}
