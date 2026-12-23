<?php

declare(strict_types=1);

namespace App\Http\Resources\v2;

use App\Models\Stopover;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    schema: 'StopoverResourceV2',
    required: [
        'id',
        'station',
        'latitude',
        'longitude',
        'arrival',
        'departure',
        'cancelled',
    ],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000')),
        new OA\Property(property: 'station', schema: new OA\Schema(ref: StationResource::class)),
        new OA\Property(property: 'latitude', schema: new OA\Schema(description: 'latitude of the stop point (e.g. platform) served by the trip', type: 'number', example: 48.993115, nullable: true)),
        new OA\Property(property: 'longitude', schema: new OA\Schema(description: 'longitude of the stop point (e.g. platform) served by the trip', type: 'number', example: 8.400761, nullable: true)),
        new OA\Property(property: 'arrival', schema: new OA\Schema(ref: StopoverEventResource::class)),
        new OA\Property(property: 'departure', schema: new OA\Schema(ref: StopoverEventResource::class)),
        new OA\Property(property: 'cancelled', schema: new OA\Schema(description: 'is this stopover cancelled?', type: 'boolean', example: false)),
    ],
)]
class StopoverResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Stopover $this */
        return [
            'id' => $this->uuid,
            'station' => new StationResource($this->station),
            'latitude' => $this->stationIdentifier?->latitude,
            'longitude' => $this->stationIdentifier?->longitude,
            'arrival' => StopoverEventResource::arrival($this->resource),
            'departure' => StopoverEventResource::departure($this->resource),
            'cancelled' => (bool) $this->cancelled,
        ];
    }
}
