<?php

namespace App\Http\Resources;

use App\Enum\StatusTagKey;
use App\Models\Checkin;
use App\Models\StatusTag;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use OpenApi\Spec as OA;

/**
 * TODO: This resource is deprecated. It mixes a checkin with the data of its trip and therefore
 *       represents no model at all. Future API versions should return proper model resources
 *       (CheckinResource, TripResource, ...) instead of this wild mix.
 *       -> finally fixed with v2 after thousand years, haha
 *
 * @deprecated use v2\StatusResource and v2\TripResource instead
 */
#[OA\Schema(
    title: 'TransportResource',
    required: [
        'trip',
        'tripUuid',
        'hafasId',
        'feed',
        'routeId',
        'category',
        'number',
        'lineName',
        'routeColor',
        'routeTextColor',
        'journeyNumber',
        'manualJourneyNumber',
        'distance',
        'points',
        'duration',
        'manualDeparture',
        'manualArrival',
        'origin',
        'destination',
        'mode',
        'operator',
        'dataSource',
    ],
    properties: [
        new OA\Property(property: 'trip', schema: new OA\Schema(type: 'integer', example: '4711')),
        new OA\Property(
            property: 'tripUuid',
            schema: new OA\Schema(description: 'Stable identifier of the trip this checkin belongs to. Use this for all trip endpoints.', type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000', nullable: true),
        ),
        new OA\Property(property: 'hafasId', schema: new OA\Schema(type: 'string', example: '1|1234|567')),
        new OA\Property(
            property: 'feed',
            schema: new OA\Schema(description: 'Transitous feed of the trip, if available', type: 'string', example: 'de-DELFI', nullable: true),
        ),
        new OA\Property(
            property: 'routeId',
            schema: new OA\Schema(description: 'GTFS route_id of the trip within its feed, if available', type: 'string', example: 'de:nvbw:90T44_:_100', nullable: true),
        ),
        new OA\Property(property: 'category', schema: new OA\Schema(ref: '#/components/schemas/HafasTravelType')),
        new OA\Property(property: 'mode', schema: new OA\Schema(ref: '#/components/schemas/MotisCategory', nullable: true)),
        new OA\Property(
            property: 'number',
            schema: new OA\Schema(description: 'Internal number of the journey', example: '4-a6s8-8'),
        ),
        new OA\Property(property: 'lineName', schema: new OA\Schema(type: 'string', example: 'S 1')),
        new OA\Property(
            property: 'routeColor',
            schema: new OA\Schema(description: 'Hex color code of the route, if available', type: 'string', example: 'FFEE00', nullable: true),
        ),
        new OA\Property(
            property: 'routeTextColor',
            schema: new OA\Schema(description: 'Hex color code of the route text, if available', type: 'string', example: 'FFFFFF', nullable: true),
        ),
        new OA\Property(property: 'journeyNumber', schema: new OA\Schema(type: 'integer', example: 85639)),
        new OA\Property(
            property: 'manualJourneyNumber',
            schema: new OA\Schema(description: 'Manual journey number, if set by the user. This is intended for use cases like ICE lines in germany that have line number but are more widely known by their train number', type: 'string', example: 'ICE 4', nullable: true),
        ),
        new OA\Property(
            property: 'distance',
            schema: new OA\Schema(description: 'Distance in meters', type: 'integer', example: 10000),
        ),
        new OA\Property(property: 'points', schema: new OA\Schema(type: 'integer', example: 37)),
        new OA\Property(
            property: 'duration',
            schema: new OA\Schema(description: 'Duration in minutes', type: 'integer', example: 30),
        ),
        new OA\Property(
            property: 'manualDeparture',
            schema: new OA\Schema(type: 'string', format: 'date-time', example: '2022-07-17T13:37:00+02:00', nullable: true),
        ),
        new OA\Property(
            property: 'manualArrival',
            schema: new OA\Schema(type: 'string', format: 'date-time', example: '2022-07-17T13:37:00+02:00', nullable: true),
        ),
        new OA\Property(property: 'origin', schema: new OA\Schema(ref: '#/components/schemas/StopoverResource')),
        new OA\Property(property: 'destination', schema: new OA\Schema(ref: '#/components/schemas/StopoverResource')),
        new OA\Property(
            property: 'operator',
            schema: new OA\Schema(ref: '#/components/schemas/OperatorResource', nullable: true),
        ),
        new OA\Property(
            property: 'dataSource',
            schema: new OA\Schema(ref: '#/components/schemas/DataSourceResource', nullable: true),
        ),
    ],
    deprecated: false,
)]
class TransportResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Checkin $this */
        $pointsEnabled = $request->user()?->points_enabled ?? true;
        $manualJourneyNumber = $this->relationLoaded('statusTags')
            ? $this->statusTags->firstWhere('key', StatusTagKey::JOURNEY_NUMBER->value)
            : StatusTag::whereStatusId($this->status_id)->whereRaw('`key` = ?', [StatusTagKey::JOURNEY_NUMBER->value])->first();

        if ($manualJourneyNumber !== null && Gate::denies('view', $manualJourneyNumber)) {
            $manualJourneyNumber = null;
        }

        return [
            'trip' => (int) $this->trip->id,
            'tripUuid' => $this->trip->uuid,
            'hafasId' => (string) $this->trip->trip_id,
            'feed' => $this->trip->feed,
            'routeId' => $this->trip->route_id,
            'category' => (string) $this->trip->category->value,
            'mode' => $this->trip->mode ? (string) $this->trip->mode->value : null,
            'number' => (string) $this->trip->number,
            'lineName' => (string) $this->trip->linename,
            'routeColor' => $this->trip->route_color,
            'routeTextColor' => $this->trip->route_text_color,
            'journeyNumber' => $this->trip->journey_number,
            'manualJourneyNumber' => $manualJourneyNumber ? $manualJourneyNumber->value : null,
            'distance' => (int) $this->distance,
            'points' => (int) $pointsEnabled ? $this->points : 0,
            'duration' => (int) $this->duration,
            'manualDeparture' => $this->manual_departure?->toIso8601String(),
            'manualArrival' => $this->manual_arrival?->toIso8601String(),
            'origin' => new StopoverResource($this->originStopover),
            'destination' => new StopoverResource($this->destinationStopover),
            'operator' => $this?->trip->operator ? new OperatorResource($this?->trip->operator) : null,
            'dataSource' => $this->trip->motisSourceLicense ? new DataSourceResource($this->trip->motisSourceLicense) : null,
        ];
    }
}
