<?php

namespace App\Http\Controllers\API\v1;

use App\Dto\Coordinate;
use App\Dto\Internal\Departure;
use App\Dto\LicenseDto;
use App\Dto\Transport\Station as StationDto;
use App\Enum\MotisCategory;
use App\Enum\StationIdentifierType;
use App\Enum\TravelType;
use App\Exceptions\Checkin\AlreadyCheckedInException;
use App\Exceptions\CheckInCollisionException;
use App\Exceptions\CheckinException;
use App\Exceptions\DataProviderException;
use App\Exceptions\NotAllowedToCheckinOtherUserException;
use App\Exceptions\StationNotOnTripException;
use App\Exceptions\TripNotFoundException;
use App\Http\Requests\CheckinRequest;
use App\Http\Resources\CheckinSuccessResource;
use App\Http\Resources\DepartureResource;
use App\Http\Resources\StationResource;
use App\Http\Resources\StatusResource;
use App\Http\Resources\TripResource;
use App\Hydrators\CheckinRequestHydrator;
use App\Models\Station;
use App\Models\Status;
use App\Repositories\TripRepository;
use App\Services\Checkin\CheckinService;
use App\Services\Checkin\StationService;
use App\Services\GeoService;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rules\Enum;
use OpenApi\Spec as OA;

class TransportController extends Controller
{
    public function __construct(
        private CheckinService $checkinService,
        private StationService $stationService
    ) {
        parent::__construct();
    }

    /**
     * @todo: This endpoint needs to be restructured to use own Resources! Currently we just throw the raw db-rest response.
     */
    #[OA\Operation\Get(
        path: '/v1/station/{id}/departures',
        operationId: 'getDepartures',
        description: 'Get departures from a station.',
        summary: 'Get departures from a station',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['create-statuses']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Checkin'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Träwelling-ID of the station (you can look this up with [trainStationAutocomplete](#/Checkin/trainStationAutocomplete))',
                in: 'path',
                required: true,
            ),
            new OA\Parameter(
                name: 'when',
                description: 'When to get the departures (default: now). If you omit the timezone, the datetime is interpreted as localtime. This is especially helpful when träwelling abroad.',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    format: 'date-time',
                    example: '2020-01-01T12:00:00.000Z',
                ),
            ),
            new OA\Parameter(
                name: 'travelType',
                description: 'Means of transport (default: all)',
                in: 'query',
                required: false,
                schema: new OA\Schema(ref: TravelType::class),
            ),
            new OA\Parameter(
                name: 'radius',
                description: 'Radius in meters around the station in which departures are searched.',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', minimum: 0, example: 500),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation',
                content: new OA\MediaType\Json(
                    required: ['data', 'meta'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: DepartureResource::class)),
                        ),
                        new OA\Property(
                            property: 'meta',
                            schema: new OA\Schema(required: ['station', 'times', 'removedLicenses', 'removedCount', 'availableTravelTypes'], properties: [
                                new OA\Property(
                                    property: 'station',
                                    schema: new OA\Schema(ref: StationDto::class),
                                ),
                                new OA\Property(
                                    property: 'times',
                                    schema: new OA\Schema(required: ['now', 'prev', 'next'], properties: [
                                        new OA\Property(
                                            property: 'now',
                                            schema: new OA\Schema(type: 'string', format: 'date-time', example: '2020-01-01T12:00:00.000Z'),
                                        ),
                                        new OA\Property(
                                            property: 'prev',
                                            schema: new OA\Schema(type: 'string', format: 'date-time', example: '2020-01-01T11:45:00.000Z'),
                                        ),
                                        new OA\Property(
                                            property: 'next',
                                            schema: new OA\Schema(type: 'string', format: 'date-time', example: '2020-01-01T12:15:00.000Z'),
                                        ),
                                    ], type: 'object'),
                                ),
                                new OA\Property(
                                    property: 'removedLicenses',
                                    schema: new OA\Schema(description: 'List of licenses that were filtered out', type: 'array', items: new OA\Schema\Items(
                                        oneOf: [
                                            new OA\Schema(
                                                type: 'string',
                                                example: 'FR: fr_horaires-sncf.gtfs',
                                            ),
                                            new OA\Schema(ref: LicenseDto::class),
                                        ],
                                    )),
                                ),
                                new OA\Property(
                                    property: 'removedCount',
                                    schema: new OA\Schema(description: 'Number of removed entries due to license filtering', type: 'integer', example: 2),
                                ),
                                new OA\Property(
                                    property: 'availableTravelTypes',
                                    schema: new OA\Schema(description: 'Travel types served at this station according to the data provider, independent of the requested travelType. Empty if unknown.', type: 'array', items: new OA\Schema\Items(ref: TravelType::class)),
                                ),
                            ], type: 'object'),
                        ),
                    ],
                    type: 'object',
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 404, description: 'Station not found'),
            new OA\Response(response: 422, description: 'Invalid input'),
            new OA\Response(response: 502, description: 'Error with our data provider'),
        ],
    )]
    public function getDepartures(Request $request, int $stationId): JsonResponse
    {
        $validated = $request->validate([
            'when' => ['nullable', 'date'],
            'travelType' => ['nullable', new Enum(TravelType::class)],
            'radius' => ['nullable', 'integer', 'min:0', 'max:' . config('trwl.motis.max_radius')],
        ]);

        $timestamp = isset($validated['when']) ? Carbon::parse($validated['when']) : now();
        $station = Station::findOrFail($stationId);
        $station->loadMissing('stationIdentifiers');

        try {
            $filtered = $this->dataProvider->getFilteredDepartures(
                station: $station,
                when: $timestamp,
                type: TravelType::tryFrom($validated['travelType'] ?? null),
                localtime: isset($validated['when']) && !preg_match('(\+|Z)', $validated['when']),
                radius: isset($validated['radius']) ? (int) $validated['radius'] : null,
            );

            $departures = $filtered->departures->sortBy(function (Departure $departure) {
                return ($departure->realDeparture ?? $departure->plannedDeparture)->toIso8601String();
            });

            $times = $departures->map(fn (Departure $d) => $d->realDeparture ?? $d->plannedDeparture)->filter()->sort();
            $prev = $timestamp->clone()->subMinutes(15);
            $next = $times->isNotEmpty() ? $times->last()->clone()->addMinute() : $timestamp->clone()->addMinutes(15);

            return $this->sendResponse(
                data: DepartureResource::collection($departures->values()),
                additional: [
                    'meta' => [
                        'station' => StationDto::fromModel($station),
                        'times' => [
                            'now' => $timestamp,
                            'prev' => $prev,
                            'next' => $next,
                        ],
                        'removedLicenses' => $filtered->removedEntries,
                        'removedCount' => $filtered->removedCount,
                        'availableTravelTypes' => MotisCategory::toTravelTypes($filtered->availableModes),
                    ],
                ]
            );
        } catch (DataProviderException $exception) {
            return $this->sendError($exception->getMessage(), 502);
        } catch (ModelNotFoundException) {
            return $this->sendError(__('controller.transport.no-station-found', [], 'en'));
        } catch (Exception $exception) {
            report($exception);

            return $this->sendError('An unknown error occurred.', 500, null, $exception);
        }
    }

    #[OA\Operation\Get(
        path: '/v1/trains/trip',
        operationId: 'getTrainTrip',
        summary: 'Get the stopovers and trip information for a given train',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['create-statuses']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Checkin'],
        parameters: [
            new OA\Parameter(
                name: 'hafasTripId',
                description: 'Trip ID (fetched from departures) or UUID of the trip',
                in: 'query',
                required: true,
                example: '1|323306|1|80|17072022',
            ),
            new OA\Parameter(
                name: 'lineName',
                description: 'line name for that train',
                in: 'query',
                required: true,
                example: 'S 4',
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(ref: TripResource::class),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 404, description: 'Trip not found'),
            new OA\Response(
                response: 503,
                description: 'There has been an error with our data provider',
            ),
        ],
    )]
    public function getTrip(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'hafasTripId' => ['required', 'string'],
            'lineName' => ['required', 'string'],
        ]);

        try {
            $trip = app(TripRepository::class)
                ->getByIdentifier(
                    tripID: $validated['hafasTripId'],
                    lineName: $validated['lineName']
                )
                ->loadMissing(['stopovers.station', 'stopovers.stationIdentifier', 'originStation', 'destinationStation']);

            return $this->sendResponse(data: new TripResource($trip));
        } catch (TripNotFoundException) {
            return $this->sendError(__('messages.exception.motis.trip-not-found', [], 'en'));
        } catch (DataProviderException $exception) {
            report($exception);

            return $this->sendError(__('messages.exception.motis.502', [], 'en'), 503);
        }
    }

    #[OA\Operation\Get(
        path: '/v1/trains/station/nearby',
        operationId: 'trainStationsNearby',
        description: 'Returns the nearest station to the given coordinates',
        summary: 'Location based search for stations',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['create-statuses']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Checkin'],
        parameters: [
            new OA\Parameter(
                name: 'latitude',
                description: 'latitude',
                in: 'query',
                required: true,
                example: 48.991,
            ),
            new OA\Parameter(
                name: 'longitude',
                description: 'longitude',
                in: 'query',
                required: true,
                example: 8.4005,
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(ref: StationResource::class),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 404, description: 'No station found'),
            new OA\Response(
                response: 503,
                description: 'There has been an error with our data provider',
            ),
        ],
    )]
    public function getNextStationByCoordinates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'min:-90', 'max:90'],
            'longitude' => ['required', 'numeric', 'min:-180', 'max:180'],
        ]);

        try {
            $nearestStation = $this->dataProvider->getNearbyStations(
                latitude: $validated['latitude'],
                longitude: $validated['longitude'],
                results: 1
            )->first();
        } catch (DataProviderException) {
            $bbox = (new GeoService())->getBoundingBox(new Coordinate($validated['latitude'], $validated['longitude']), 100, 6);

            $nearestStation = Station::whereBetween('latitude', [$bbox->lowerRight->latitude, $bbox->upperLeft->latitude])
                ->whereBetween('longitude', [$bbox->lowerRight->longitude, $bbox->upperLeft->longitude])
                ->whereHas('stationIdentifiers', fn ($q) => $q->where('type', StationIdentifierType::DE_DB_IBNR->value))
                ->orderBy('id', 'asc')
                ->first();
        }

        if ($nearestStation === null) {
            return $this->sendError(__('controller.transport.no-station-found', [], 'en'));
        }

        return $this->sendResponse(new StationResource($nearestStation));
    }

    #[OA\Operation\Post(
        path: '/v1/trains/checkin',
        operationId: 'createCheckin',
        summary: 'Check in to a trip.',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['create-statuses']), new OA\Security\Requirement(scheme: 'token')],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType\Json(ref: CheckinRequest::class),
        ),
        tags: ['Checkin'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(ref: CheckinSuccessResource::class),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(
                response: 403,
                description: 'Forbidden — one or more users in `with` cannot be checked in',
                content: new OA\MediaType\Json(
                    required: ['message', 'meta'],
                    properties: [
                        new OA\Property(property: 'message', schema: new OA\Schema(type: 'string', example: 'You are not allowed to check in the following users: 1')),
                        new OA\Property(
                            property: 'meta',
                            schema: new OA\Schema(required: ['invalidUsers'], properties: [
                                new OA\Property(property: 'invalidUsers', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'integer', example: 1))),
                            ], type: 'object'),
                        ),
                    ],
                ),
            ),
            new OA\Response(
                response: 409,
                description: 'Checkin collision',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(required: ['conflicts'], properties: [
                                new OA\Property(
                                    property: 'conflicts',
                                    schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: StatusResource::class))
                                ),
                            ], type: 'object')
                        ),
                    ]
                )
            ),
        ],
    )]
    public function create(CheckinRequest $request): JsonResponse
    {
        $this->authorize('create', Status::class);

        try {
            $dto = new CheckinRequestHydrator($request)->hydrateFromApi();
            $checkinResponse = $this->checkinService->checkin($dto);

            return $this->sendResponse(new CheckinSuccessResource($checkinResponse), 201);
        } catch (NotAllowedToCheckinOtherUserException $exception) {
            return $this->sendError(
                error: 'You are not allowed to check in the following users: ' . implode(',', $exception->users),
                code: 403,
                additional: [
                    'invalidUsers' => $exception->users,
                ]
            );
        } catch (CheckInCollisionException $exception) {
            $statuses = Status::with([
                'event', 'likes', 'user', 'createdByUser',
                'checkin.originStopover.station', 'checkin.destinationStopover.station',
                'checkin.trip.operator', 'checkin.trip.motisSourceLicense',
                'checkin.statusTags', 'tags', 'mentions.mentioned', 'ticket', 'client',
            ])->whereIn('id', $exception->checkins->pluck('status_id'))->get();

            return response()->json([
                'data' => [
                    'conflicts' => StatusResource::collection($statuses),
                ],
            ], 409);
        } catch (StationNotOnTripException) {
            return $this->sendError('Given stations are not on the trip/have wrong departure/arrival.', 400);
        } catch (DataProviderException|CheckinException $exception) {
            return $this->sendError($exception->getMessage(), 400);
        } catch (AlreadyCheckedInException) {
            return $this->sendError(__('messages.exception.already-checkedin', [], 'en'), 400);
        } catch (Exception $exception) {
            report($exception);

            return $this->sendError('An unknown error occurred.', 500, null, $exception);
        }
    }

    #[OA\Operation\Get(
        path: '/v1/trains/station/autocomplete/{query}',
        operationId: 'trainStationAutocomplete',
        description: 'This request returns an array of max. 10 station objects matching the query. **CAUTION:** All slashes (as well as encoded to %2F) in {query} need to be replaced, preferrably by a space (%20)',
        summary: 'Autocomplete for stations',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['create-statuses']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Checkin'],
        parameters: [
            new OA\Parameter(
                name: 'query',
                description: 'station query',
                in: 'path',
                example: 'Karls',
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: StationResource::class)),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(
                response: 503,
                description: 'There has been an error with our data provider',
            ),
        ],
    )]
    public function getTrainStationAutocomplete(string $query): JsonResponse
    {
        try {
            $trainAutocompleteResponse = $this->stationService->search($query);

            return $this->sendResponse(StationResource::collection($trainAutocompleteResponse));
        } catch (DataProviderException $e) {
            // check if app is in debug mode
            return $this->sendError(
                'There has been an error with our data provider',
                503,
                null,
                $e
            );
        }
    }

    #[OA\Operation\Get(
        path: '/v1/trains/station/history',
        operationId: 'trainStationHistory',
        description: 'This request returns an array of max. 10 most recent station objects that the user has arrived at.',
        summary: 'History for stations',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['create-statuses']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Checkin'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: StationResource::class)),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ],
    )]
    public function getTrainStationHistory(): AnonymousResourceCollection
    {
        return StationResource::collection(
            $this->stationService->getLatestArrivalsForUser(\auth()->user(), 10)
        );
    }
}
