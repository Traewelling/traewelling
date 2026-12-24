<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Trip;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'AdminTrip',
    required: ['id', 'uuid', 'tripId', 'feed', 'routeId', 'checkinsCount', 'category', 'mode', 'number', 'lineName', 'routeColor', 'journeyNumber',
        'operator', 'source', 'user', 'lastRefreshed', 'origin', 'destination', 'stopovers', 'statuses'],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'uuid', schema: new OA\Schema(type: 'string', format: 'uuid', nullable: true)),
        new OA\Property(property: 'tripId', schema: new OA\Schema(type: 'string')),
        new OA\Property(property: 'feed', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'routeId', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'checkinsCount', schema: new OA\Schema(type: 'integer', nullable: true)),
        new OA\Property(property: 'category', schema: new OA\Schema(type: 'string')),
        new OA\Property(property: 'mode', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'number', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'lineName', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'routeColor', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'journeyNumber', schema: new OA\Schema(type: 'integer', nullable: true)),
        new OA\Property(property: 'operator', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'source', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'user', schema: new OA\Schema(ref: LightUserResource::class, nullable: true)),
        new OA\Property(property: 'lastRefreshed', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true)),
        new OA\Property(
            property: 'origin',
            schema: new OA\Schema(type: 'object', nullable: true, properties: [
                new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
                new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
            ]),
        ),
        new OA\Property(
            property: 'destination',
            schema: new OA\Schema(type: 'object', nullable: true, properties: [
                new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
                new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
            ]),
        ),
        new OA\Property(
            property: 'stopovers',
            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: AdminStopoverResource::class)),
        ),
        new OA\Property(
            property: 'statuses',
            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: AdminStatusResource::class)),
        ),
    ],
)]
class AdminTripResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Trip $this */
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'tripId' => $this->trip_id,
            'feed' => $this->feed,
            'routeId' => $this->route_id,
            'checkinsCount' => $this->checkins_count,
            'category' => $this->category->value,
            'mode' => $this->mode?->value,
            'number' => $this->number,
            'lineName' => $this->linename,
            'routeColor' => $this->route_color,
            'journeyNumber' => $this->journey_number,
            'operator' => $this->operator?->name,
            'source' => $this->source?->name,
            'user' => $this->whenLoaded('user', fn () => $this->user ? new LightUserResource($this->user) : null),
            'lastRefreshed' => $this->last_refreshed?->toIso8601String(),
            'origin' => $this->whenLoaded('originStation', fn () => $this->originStation ? [
                'id' => (int) $this->origin_id,
                'name' => $this->originStation->name,
            ] : null),
            'destination' => $this->whenLoaded('destinationStation', fn () => $this->destinationStation ? [
                'id' => (int) $this->destination_id,
                'name' => $this->destinationStation->name,
            ] : null),
            'stopovers' => AdminStopoverResource::collection($this->whenLoaded('stopovers')),
            'statuses' => $this->whenLoaded('checkins', fn () => AdminStatusResource::collection(
                $this->checkins->map(fn ($checkin) => $checkin->status)->filter()
            )),
        ];
    }
}
