<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Dto\Internal\Departure;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'Departure',
    description: 'A single departure at a station',
    required: ['tripId', 'when', 'plannedWhen', 'platform', 'plannedPlatform', 'direction', 'line', 'cancelled', 'station', 'operator'],
    properties: [
        new OA\Property(property: 'tripId', schema: new OA\Schema(description: 'Unique trip identifier', type: 'string', example: '1|200513|0|81|6012023')),
        new OA\Property(property: 'when', schema: new OA\Schema(description: 'Actual departure time (null if no realtime data)', type: 'string', format: 'date-time', example: '2023-01-06T13:49:00+01:00', nullable: true)),
        new OA\Property(property: 'plannedWhen', schema: new OA\Schema(description: 'Scheduled departure time', type: 'string', format: 'date-time', example: '2023-01-06T13:49:00+01:00')),
        new OA\Property(property: 'platform', schema: new OA\Schema(description: 'Actual platform (null if no realtime data)', type: 'string', example: '3a', nullable: true)),
        new OA\Property(property: 'plannedPlatform', schema: new OA\Schema(description: 'Scheduled platform', type: 'string', example: '3', nullable: true)),
        new OA\Property(property: 'direction', schema: new OA\Schema(description: 'Final destination of the trip', type: 'string', example: 'Zürich HB')),
        new OA\Property(
            property: 'line',
            schema: new OA\Schema(properties: [
                new OA\Property(property: 'type', schema: new OA\Schema(type: 'string', example: 'line')),
                new OA\Property(property: 'id', schema: new OA\Schema(type: 'string', example: 'EC 9')),
                new OA\Property(property: 'fahrtNr', schema: new OA\Schema(description: 'Journey number', type: 'string', example: '9')),
                new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'EC 9')),
                new OA\Property(property: 'color', schema: new OA\Schema(description: 'Route color as hex (without #)', type: 'string', example: 'ff2e3e', nullable: true)),
                new OA\Property(property: 'textColor', schema: new OA\Schema(description: 'Route text color as hex (without #)', type: 'string', example: 'ffffff', nullable: true)),
                new OA\Property(property: 'mode', schema: new OA\Schema(description: 'Transit mode', type: 'string', example: 'TRAIN', nullable: true)),
                new OA\Property(property: 'product', schema: new OA\Schema(description: 'Product category', type: 'string', example: 'national', nullable: true)),
            ], type: 'object'),
        ),
        new OA\Property(property: 'cancelled', schema: new OA\Schema(description: 'Whether this departure is cancelled', type: 'boolean', example: false)),
        new OA\Property(property: 'station', schema: new OA\Schema(ref: '#/components/schemas/StationResource')),
        new OA\Property(property: 'operator', schema: new OA\Schema(ref: OperatorResource::class, nullable: true)),
    ],
)]
class DepartureResource extends JsonResource
{
    /** @var Departure */
    public $resource;

    public function toArray($request): array
    {
        return [
            'tripId' => $this->resource->trip->tripId,
            'when' => $this->resource->realDeparture?->toIso8601String(),
            'plannedWhen' => $this->resource->plannedDeparture->toIso8601String(),
            'platform' => $this->resource->realPlatform,
            'plannedPlatform' => $this->resource->plannedPlatform,
            'direction' => $this->resource->trip->direction,
            'line' => [
                'type' => 'line',
                'id' => $this->resource->trip->lineName,
                'fahrtNr' => $this->resource->trip->number,
                'name' => $this->resource->trip->lineName,
                'color' => $this->resource->trip->routeColor,
                'textColor' => $this->resource->trip->routeTextColor,
                'mode' => $this->resource->trip->mode?->value,
                'product' => $this->resource->trip->category,
            ],
            'cancelled' => $this->resource->cancelled,
            'station' => new StationResource($this->resource->station),
            'operator' => $this->resource->trip->operator ? new OperatorResource($this->resource->trip->operator) : null,
        ];
    }
}
