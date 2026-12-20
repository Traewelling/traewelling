<?php

declare(strict_types=1);

namespace App\Http\Resources\v2;

use App\Models\Event;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'EventResourceV2',
    required: ['id', 'name', 'slug', 'hashtag', 'host', 'url', 'begin', 'end', 'station', 'isPride', 'totalDuration', 'totalDistance'],
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000'),
        new OA\Property(property: 'name', type: 'string', example: 'InnoTrans 2026'),
        new OA\Property(property: 'slug', type: 'string', example: 'innotrans_2026'),
        new OA\Property(property: 'hashtag', type: 'string', example: 'InnoTrans2026', nullable: true),
        new OA\Property(property: 'host', type: 'string', example: 'Messe Berlin GmbH', nullable: true),
        new OA\Property(property: 'url', type: 'string', example: 'https://www.innotrans.com', nullable: true),
        new OA\Property(property: 'begin', type: 'string', format: 'date-time', example: '2026-09-22T00:00:00+02:00'),
        new OA\Property(property: 'end', type: 'string', format: 'date-time', example: '2026-09-25T23:59:59+02:00'),
        new OA\Property(property: 'isPride', type: 'boolean', example: false),
        new OA\Property(property: 'station', ref: StationResource::class, nullable: true),
        new OA\Property(property: 'totalDistance', type: 'integer', example: 12345),
        new OA\Property(property: 'totalDuration', type: 'integer', example: 12345),
    ],
)]
class EventResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Event $this */
        return [
            'id' => $this->uuid,
            'name' => $this->name,
            'slug' => $this->slug,
            'hashtag' => $this->hashtag,
            'host' => $this->host,
            'url' => $this->url,
            'begin' => ($this->event_start ?? $this->checkin_start)->toIso8601String(),
            'end' => ($this->event_end ?? $this->checkin_end)->toIso8601String(),
            'isPride' => (bool) $this->isPride,
            'station' => $this->station ? new StationResource($this->station) : null,
            'totalDistance' => $this->total_distance ?? 0,
            'totalDuration' => $this->total_duration ?? 0,
        ];
    }
}
