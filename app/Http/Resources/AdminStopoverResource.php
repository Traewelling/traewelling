<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Stopover;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'AdminStopover',
    required: ['id', 'uuid', 'station', 'arrivalPlanned', 'arrivalReal', 'departurePlanned', 'departureReal', 'routeSegmentId', 'routeSegmentType', 'stationIdentifierId'],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'uuid', schema: new OA\Schema(type: 'string', format: 'uuid', nullable: true)),
        new OA\Property(
            property: 'station',
            schema: new OA\Schema(properties: [
                new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
                new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
            ], type: 'object'),
        ),
        new OA\Property(property: 'arrivalPlanned', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true)),
        new OA\Property(property: 'arrivalReal', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true)),
        new OA\Property(property: 'departurePlanned', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true)),
        new OA\Property(property: 'departureReal', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true)),
        new OA\Property(property: 'routeSegmentId', schema: new OA\Schema(type: 'string', format: 'uuid', nullable: true)),
        new OA\Property(property: 'routeSegmentType', schema: new OA\Schema(type: 'string', nullable: true, enum: ['identifier', 'station'])),
        new OA\Property(property: 'stationIdentifierId', schema: new OA\Schema(type: 'string', format: 'uuid', nullable: true)),
    ],
)]
class AdminStopoverResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Stopover $this */
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'station' => [
                'id' => $this->station->id,
                'name' => $this->station->name,
            ],
            'arrivalPlanned' => $this->arrival_planned?->toIso8601String(),
            'arrivalReal' => $this->arrival_real?->toIso8601String(),
            'departurePlanned' => $this->departure_planned?->toIso8601String(),
            'departureReal' => $this->departure_real?->toIso8601String(),
            'routeSegmentId' => $this->route_segment_id,
            'routeSegmentType' => $this->route_segment_id
                ? ($this->routeSegment?->from_identifier_id && $this->routeSegment?->to_identifier_id
                    ? 'identifier'
                    : 'station')
                : null,
            'stationIdentifierId' => $this->station_identifier_id,
        ];
    }
}
