<?php

namespace App\Http\Resources;

use App\Models\Event;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

/**
 * @deprecated use v2\EventResource instead
 */
#[OA\Schema(
    title: 'Event',
    required: ['id', 'uuid', 'name', 'slug', 'hashtag', 'host', 'url', 'begin', 'end', 'station', 'isPride', 'totalDuration', 'totalDistance'],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 39)),
        new OA\Property(property: 'uuid', schema: new OA\Schema(type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000')),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: '9-Euro-Ticket')),
        new OA\Property(property: 'slug', schema: new OA\Schema(type: 'string', example: '9_euro_ticket')),
        new OA\Property(property: 'hashtag', schema: new OA\Schema(type: 'string', example: 'NeunEuroTicket', nullable: true)),
        new OA\Property(property: 'host', schema: new OA\Schema(type: 'string', example: '9-Euro-Ticket GmbH', nullable: true)),
        new OA\Property(property: 'url', schema: new OA\Schema(type: 'string', example: 'https://9-euro-ticket.de', nullable: true)),
        new OA\Property(property: 'begin', schema: new OA\Schema(type: 'string', format: 'date', example: '2022-01-01')),
        new OA\Property(property: 'end', schema: new OA\Schema(type: 'string', format: 'date', example: '2022-01-02')),
        new OA\Property(property: 'isPride', schema: new OA\Schema(type: 'boolean', example: true)),
        new OA\Property(property: 'station', schema: new OA\Schema(ref: StationResource::class, nullable: true)),
        new OA\Property(property: 'totalDistance', schema: new OA\Schema(type: 'integer', example: 12345)),
        new OA\Property(property: 'totalDuration', schema: new OA\Schema(type: 'integer', example: 12345)),
    ],
    deprecated: false,
)]
class EventResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Event $this */
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'slug' => $this->slug,
            'hashtag' => $this->hashtag,
            'host' => $this->host,
            'url' => $this->url,
            'begin' => ($this->event_start ?? $this->checkin_start)->toIso8601String(),
            'end' => ($this->event_end ?? $this->checkin_end)->toIso8601String(),
            'isPride' => (bool) $this->isPride,
            'station' => new StationResource($this->station),
            'totalDistance' => $this->total_distance ?? 0,
            'totalDuration' => $this->total_duration ?? 0,
        ];
    }
}
