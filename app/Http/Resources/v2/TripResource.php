<?php

declare(strict_types=1);

namespace App\Http\Resources\v2;

use App\Enum\HafasTravelType;
use App\Enum\MotisCategory;
use App\Http\Resources\DataSourceResource;
use App\Models\Trip;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'TripResourceV2',
    required: [
        'id',
        'sourceTripId',
        'feed',
        'routeId',
        'category',
        'mode',
        'number',
        'lineName',
        'routeColor',
        'routeTextColor',
        'journeyNumber',
        'origin',
        'destination',
        'operator',
        'dataSource',
    ],
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000'),
        new OA\Property(property: 'sourceTripId', description: 'Identifier of the trip at its source', type: 'string', example: '20260101_12:00_de-DELFI_12345'),
        new OA\Property(property: 'feed', description: 'Transitous feed of the trip, if available', type: 'string', example: 'de-DELFI', nullable: true),
        new OA\Property(property: 'routeId', description: 'GTFS route_id of the trip within its feed, if available', type: 'string', example: 'de:nvbw:90T44_:_100', nullable: true),
        new OA\Property(property: 'category', ref: HafasTravelType::class),
        new OA\Property(property: 'mode', ref: MotisCategory::class, nullable: true),
        new OA\Property(property: 'number', type: 'string', example: '4-a6s8-8'),
        new OA\Property(property: 'lineName', type: 'string', example: 'S 1'),
        new OA\Property(property: 'routeColor', description: 'Hex color code of the route, if available', type: 'string', example: 'FFEE00', nullable: true),
        new OA\Property(property: 'routeTextColor', description: 'Hex color code of the route text, if available', type: 'string', example: 'FFFFFF', nullable: true),
        new OA\Property(property: 'journeyNumber', type: 'integer', example: 85639, nullable: true),
        new OA\Property(property: 'origin', ref: StationResource::class),
        new OA\Property(property: 'destination', ref: StationResource::class),
        new OA\Property(property: 'operator', ref: OperatorResource::class, nullable: true),
        new OA\Property(property: 'dataSource', ref: DataSourceResource::class, nullable: true),
    ],
)]
class TripResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Trip $this */
        return [
            'id' => $this->uuid,
            'sourceTripId' => $this->trip_id,
            'feed' => $this->feed,
            'routeId' => $this->route_id,
            'category' => $this->category->value,
            'mode' => $this->mode?->value,
            'number' => (string) $this->number,
            'lineName' => (string) $this->linename,
            'routeColor' => $this->route_color,
            'routeTextColor' => $this->route_text_color,
            'journeyNumber' => $this->journey_number,
            'origin' => new StationResource($this->originStation),
            'destination' => new StationResource($this->destinationStation),
            'operator' => $this->operator ? new OperatorResource($this->operator) : null,
            'dataSource' => $this->motisSourceLicense ? new DataSourceResource($this->motisSourceLicense) : null,
        ];
    }
}
