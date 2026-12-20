<?php

declare(strict_types=1);

namespace App\Http\Resources\v2;

use App\Http\Resources\AreaResource;
use App\Http\Resources\StationIdentifierResource;
use App\Models\Station;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'StationResourceV2',
    required: ['id', 'name', 'latitude', 'longitude', 'timeOffset', 'areas', 'identifiers', 'createdAt'],
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000'),
        new OA\Property(property: 'name', type: 'string', example: 'Karlsruhe Hbf'),
        new OA\Property(property: 'latitude', type: 'number', example: 48.993207),
        new OA\Property(property: 'longitude', type: 'number', example: 8.400977),
        new OA\Property(property: 'timeOffset', type: 'integer', example: 60, nullable: true),
        new OA\Property(property: 'areas', type: 'array', items: new OA\Items(ref: AreaResource::class), nullable: true),
        new OA\Property(property: 'identifiers', type: 'array', items: new OA\Items(ref: StationIdentifierResource::class), nullable: true),
        new OA\Property(property: 'createdAt', type: 'string', format: 'date-time', example: '2022-07-17T11:37:00Z', nullable: true),
    ],
)]
class StationResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Station $this */
        return [
            'id' => $this->uuid,
            'name' => $this->name,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'timeOffset' => $this->time_offset, // TODO: still required? (@Levin???)
            'areas' => $this->relationLoaded('areas') ? AreaResource::collection($this->areas) : null,
            'identifiers' => $this->relationLoaded('stationIdentifiers') ? StationIdentifierResource::collection($this->stationIdentifiers) : null,
            'createdAt' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
