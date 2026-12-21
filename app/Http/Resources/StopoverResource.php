<?php

namespace App\Http\Resources;

use App\Models\Stopover;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * @deprecated use v2\StopoverResource instead
 */
#[OA\Schema(
    title: 'StopoverResource',
    required: [
        'id',
        'uuid',
        'station',
        'latitude',
        'longitude',
        'arrivalPlanned',
        'arrivalReal',
        'arrivalPlatformPlanned',
        'arrivalPlatformReal',
        'departurePlanned',
        'departureReal',
        'departurePlatformPlanned',
        'departurePlatformReal',
        'platform',
        'isArrivalDelayed',
        'isDepartureDelayed',
        'cancelled',
    ],
    properties: [
        new OA\Property(
            property: 'id',
            description: 'Unique ID of this stopover within the trip. Use station for station details.',
            type: 'integer',
            example: 987654,
        ),
        new OA\Property(
            property: 'uuid',
            description: 'Stable identifier of this stopover. Will become the primary key later.',
            type: 'string',
            format: 'uuid',
            example: '00000000-0000-0000-0000-000000000000',
            nullable: true,
        ),
        new OA\Property(property: 'station', ref: StationResource::class),
        new OA\Property(
            property: 'latitude',
            description: 'latitude of the stop point (e.g. platform) served by the trip',
            type: 'number',
            example: 48.993115,
            nullable: true,
        ),
        new OA\Property(
            property: 'longitude',
            description: 'longitude of the stop point (e.g. platform) served by the trip',
            type: 'number',
            example: 8.400761,
            nullable: true,
        ),
        new OA\Property(
            property: 'arrivalPlanned',
            description: 'planned arrival according to timetable records',
            type: 'string',
            format: 'date-time',
            example: '2022-07-17T13:37:00+02:00',
            nullable: true,
        ),
        new OA\Property(
            property: 'arrivalReal',
            description: 'real arrival according to live data',
            type: 'string',
            format: 'date-time',
            example: '2022-07-17T13:37:00+02:00',
            nullable: true,
        ),
        new OA\Property(
            property: 'arrivalPlatformPlanned',
            description: 'planned arrival platform according to timetable records',
            type: 'string',
            example: '5',
            nullable: true,
        ),
        new OA\Property(
            property: 'arrivalPlatformReal',
            description: 'real arrival platform according to live data',
            type: 'string',
            example: '5 A-F',
            nullable: true,
        ),
        new OA\Property(
            property: 'departurePlanned',
            description: 'planned departure according to timetable records',
            type: 'string',
            format: 'date-time',
            example: '2022-07-17T13:37:00+02:00',
            nullable: true,
        ),
        new OA\Property(
            property: 'departureReal',
            description: 'real departure according to live data',
            type: 'string',
            format: 'date-time',
            example: '2022-07-17T13:37:00+02:00',
            nullable: true,
        ),
        new OA\Property(
            property: 'departurePlatformPlanned',
            description: 'planned departure platform according to timetable records',
            type: 'string',
            example: '5',
            nullable: true,
        ),
        new OA\Property(
            property: 'departurePlatformReal',
            description: 'real departure platform according to live data',
            type: 'string',
            example: '5 A-F',
            nullable: true,
        ),
        new OA\Property(property: 'platform', type: 'string', example: '5 A-F', nullable: true),
        new OA\Property(
            property: 'isArrivalDelayed',
            description: 'Deprecated. Please check if a stop is delayed by compare planned and real time.',
            type: 'boolean',
            example: false,
            deprecated: true,
        ),
        new OA\Property(
            property: 'isDepartureDelayed',
            description: 'Deprecated. Please check if a stop is delayed by compare planned and real time.',
            type: 'boolean',
            example: false,
            deprecated: true,
        ),
        new OA\Property(
            property: 'cancelled',
            description: 'is this stopover cancelled?',
            type: 'boolean',
            example: false,
        ),
    ],
    deprecated: false,
)]
class StopoverResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Stopover $this */
        return [
            'id' => (int) $this->id,
            'uuid' => $this->uuid,
            'station' => new StationResource($this->station),
            'latitude' => $this->stationIdentifier?->latitude,
            'longitude' => $this->stationIdentifier?->longitude,
            'arrivalPlanned' => $this->arrival_planned?->toIso8601String(),
            'arrivalReal' => $this->arrival_real?->toIso8601String(),
            'arrivalPlatformPlanned' => $this->arrival_platform_planned ?? null,
            'arrivalPlatformReal' => $this->arrival_platform_real ?? null,
            'departurePlanned' => $this->departure_planned?->toIso8601String(),
            'departureReal' => $this->departure_real?->toIso8601String(),
            'departurePlatformPlanned' => $this->departure_platform_planned ?? null,
            'departurePlatformReal' => $this->departure_platform_real ?? null,
            'platform' => $this->platform ?? null,
            'isArrivalDelayed' => (bool) $this->isArrivalDelayed,
            'isDepartureDelayed' => (bool) $this->isDepartureDelayed,
            'cancelled' => (bool) ($this->cancelled ?? false),
        ];
    }
}
