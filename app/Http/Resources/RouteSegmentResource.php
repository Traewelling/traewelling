<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\RouteSegment;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'RouteSegmentResource',
    required: ['id', 'fromStation', 'toStation', 'fromIdentifier', 'toIdentifier', 'distance', 'duration', 'pathType', 'polyline', 'polylinePrecision', 'customWaypointsCount', 'customWaypoints', 'tripsCount'],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'string', format: 'uuid', example: '01960000-0000-7000-8000-000000000001')),
        new OA\Property(property: 'fromStation', schema: new OA\Schema(ref: StationResource::class, nullable: true)),
        new OA\Property(property: 'toStation', schema: new OA\Schema(ref: StationResource::class, nullable: true)),
        new OA\Property(property: 'fromIdentifier', schema: new OA\Schema(ref: StationIdentifierResource::class, nullable: true)),
        new OA\Property(property: 'toIdentifier', schema: new OA\Schema(ref: StationIdentifierResource::class, nullable: true)),
        new OA\Property(property: 'distance', schema: new OA\Schema(description: 'Distance in meters', type: 'integer', example: 42300, nullable: true)),
        new OA\Property(property: 'duration', schema: new OA\Schema(description: 'Duration in seconds', type: 'integer', example: 5400, nullable: true)),
        new OA\Property(property: 'pathType', schema: new OA\Schema(type: 'string', example: 'rails', nullable: true)),
        new OA\Property(property: 'polyline', schema: new OA\Schema(description: 'Google Encoded Polyline', type: 'string', example: '_p~iF~ps|U_ulLnnqC_mqNvxq`@')),
        new OA\Property(property: 'polylinePrecision', schema: new OA\Schema(type: 'integer', example: 5)),
        new OA\Property(property: 'customWaypointsCount', schema: new OA\Schema(description: 'Number of custom waypoints, or null if none set', type: 'integer', example: 4, nullable: true)),
        new OA\Property(
            property: 'customWaypoints',
            schema: new OA\Schema(description: 'Custom waypoint coordinates used as BRouter input, or null if not set.', type: 'array', items: new OA\Schema\Items(
                properties: [
                    new OA\Property(property: 'lat', schema: new OA\Schema(type: 'number')),
                    new OA\Property(property: 'lng', schema: new OA\Schema(type: 'number')),
                ],
                type: 'object',
            ), nullable: true),
        ),
        new OA\Property(property: 'tripsCount', schema: new OA\Schema(description: 'Number of trips using this segment.', type: 'integer', example: 12, nullable: true)),
    ],
)]
class RouteSegmentResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var RouteSegment $this */
        return [
            'id' => $this->id,
            'fromStation' => $this->whenLoaded('fromStation', fn () => new StationResource($this->fromStation)),
            'toStation' => $this->whenLoaded('toStation', fn () => new StationResource($this->toStation)),
            'fromIdentifier' => new StationIdentifierResource($this->whenLoaded('fromIdentifier')),
            'toIdentifier' => new StationIdentifierResource($this->whenLoaded('toIdentifier')),
            'distance' => $this->distance,
            'duration' => $this->duration,
            'pathType' => $this->path_type,
            'polyline' => $this->polyline,
            'polylinePrecision' => $this->polyline_precision,
            'customWaypointsCount' => $this->when(
                $this->custom_waypoints !== null,
                fn () => count($this->custom_waypoints),
            ),
            'customWaypoints' => $this->custom_waypoints,
            'tripsCount' => $this->when(isset($this->trips_count), fn () => $this->trips_count),
        ];
    }
}
