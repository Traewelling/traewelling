<?php

namespace App\Http\Controllers\API\v1;

use App\DataProviders\Motis;
use App\Dto\StationUsageDto;
use App\Dto\StationUsageMoveResultDto;
use App\Enum\DataProvider;
use App\Enum\StationIdentifierType;
use App\Http\Resources\StationResource;
use App\Models\Station;
use App\Models\StationIdentifier;
use App\Models\User;
use App\Repositories\StationRepository;
use App\Services\Checkin\StationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Log;
use OpenApi\Spec as OA;

class StationController extends Controller
{
    public function __construct(
        private StationRepository $stationRepository,
        private StationService $stationService
    ) {}

    #[OA\Operation\Post(
        path: '/v1/stations',
        operationId: 'createStation',
        description: 'Admin only. Create a station from a name and coordinates.',
        summary: 'Create a station',
        tags: ['Stations'],
    )]
    #[OA\Operation\Post(
        path: '/v1/station',
        operationId: 'createStationLegacy',
        description: 'Admin only. Create a station from a name and coordinates.',
        summary: 'Create a station',
        tags: ['Stations'],
    )]
    #[OA\Security\Requirement(scheme: 'passport', scopes: ['*'], fan: OA\Fan::All)]
    #[OA\Security\Requirement(scheme: 'token', fan: OA\Fan::All)]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType\Json(
            required: ['name', 'latitude', 'longitude'],
            properties: [
                new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', maxLength: 255)),
                new OA\Property(property: 'latitude', schema: new OA\Schema(type: 'number', format: 'float', minimum: -90, maximum: 90)),
                new OA\Property(property: 'longitude', schema: new OA\Schema(type: 'number', format: 'float', minimum: -180, maximum: 180)),
            ],
        ),
        fan: OA\Fan::All,
    )]
    #[OA\Response(
        response: 201,
        description: 'Created station',
        content: new OA\MediaType\Json(
            required: ['data'],
            properties: [new OA\Property(property: 'data', schema: new OA\Schema(ref: '#/components/schemas/StationResource'))],
        ),
        fan: OA\Fan::All,
    )]
    #[OA\Response(response: 403, description: 'Forbidden', fan: OA\Fan::All)]
    #[OA\Response(response: 422, description: 'Validation error', fan: OA\Fan::All)]
    public function store(Request $request): StationResource
    {
        $this->authorize('create', Station::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
        $station = Station::create($validated);

        return new StationResource($station);
    }

    #[OA\Operation\Get(
        path: '/v1/stations/{id}/usages',
        operationId: 'getStationUsages',
        description: 'Admin only. Returns the number of records referencing this station. The station can only be deleted when all counts are zero.',
        summary: 'Get station usage counts',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['*']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Stations'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Station ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Usage counts',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(property: 'data', schema: new OA\Schema(ref: StationUsageDto::class)),
                    ],
                ),
            ),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Station not found'),
        ],
    )]
    public function usages(int $id): JsonResponse
    {
        $station = Station::findOrFail($id);
        $this->authorize('update', $station);

        return response()->json(['data' => $this->stationRepository->getUsageCounts($station)]);
    }

    #[OA\Operation\Put(
        path: '/v1/stations/{id}/usages/move',
        operationId: 'moveStationUsages',
        description: 'Admin only. Moves records referencing this station to another station, so the station can be emptied and deleted. '
                     . 'Stopovers already existing identically on the target station are merged into them. '
                     . 'Route segment sides bound to a station identifier are not moved here, they follow their identifier via the identifier move endpoint. '
                     . 'Station identifiers must also be moved via their own endpoint.',
        summary: 'Move station references to another station',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['*']), new OA\Security\Requirement(scheme: 'token')],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType\Json(
                required: ['target_station_id'],
                properties: [
                    new OA\Property(property: 'target_station_id', schema: new OA\Schema(type: 'integer', example: 42)),
                    new OA\Property(
                        property: 'types',
                        schema: new OA\Schema(description: 'Reference types to move. Defaults to all movable types.', type: 'array', items: new OA\Schema\Items(type: 'string', enum: ['stopovers', 'trips', 'events', 'eventSuggestions', 'routeSegments', 'homeUsers'])),
                    ),
                ],
            ),
        ),
        tags: ['Stations'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Source station ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'References moved',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(property: 'data', schema: new OA\Schema(ref: StationUsageMoveResultDto::class)),
                    ],
                ),
            ),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Station not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function moveUsages(Request $request, int $id): JsonResponse
    {
        $station = Station::findOrFail($id);
        $this->authorize('update', $station);

        $validated = $request->validate([
            'target_station_id' => ['required', 'integer', 'exists:train_stations,id'],
            'types' => ['sometimes', 'array', 'min:1'],
            'types.*' => ['string', Rule::in(StationUsageMoveResultDto::MOVABLE_TYPES)],
        ]);

        if ((int) $validated['target_station_id'] === $id) {
            return $this->sendError('Target station must be different from the source station', 422);
        }

        $targetStation = Station::findOrFail($validated['target_station_id']);
        $this->authorize('update', $targetStation);

        $result = $this->stationService->moveStationReferences(
            $station,
            $targetStation,
            $validated['types'] ?? StationUsageMoveResultDto::MOVABLE_TYPES,
            $request->user(),
        );

        return response()->json(['data' => $result]);
    }

    #[OA\Operation\Delete(
        path: '/v1/stations/{id}',
        operationId: 'deleteStation',
        description: 'Admin only. Deletes a station. Only possible when no other records reference the station, see the usages endpoint.',
        summary: 'Delete a station',
        tags: ['Stations'],
    )]
    #[OA\Operation\Delete(
        path: '/v1/station/{id}',
        operationId: 'deleteStationLegacy',
        description: 'Admin only. Deletes a station. Only possible when no other records reference the station, see the usages endpoint.',
        summary: 'Delete a station',
        tags: ['Stations'],
    )]
    #[OA\Security\Requirement(scheme: 'passport', scopes: ['*'], fan: OA\Fan::All)]
    #[OA\Security\Requirement(scheme: 'token', fan: OA\Fan::All)]
    #[OA\Parameter(name: 'id', description: 'Station ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), fan: OA\Fan::All)]
    #[OA\Response(response: 204, description: 'Station deleted', fan: OA\Fan::All)]
    #[OA\Response(response: 403, description: 'Forbidden', fan: OA\Fan::All)]
    #[OA\Response(response: 404, description: 'Station not found', fan: OA\Fan::All)]
    #[OA\Response(
        response: 409,
        description: 'Station is still referenced by other records',
        content: new OA\MediaType\Json(
            required: ['message', 'data'],
            properties: [
                new OA\Property(property: 'message', schema: new OA\Schema(type: 'string', example: 'Station is still in use and cannot be deleted')),
                new OA\Property(property: 'data', schema: new OA\Schema(ref: StationUsageDto::class)),
            ],
        ),
        fan: OA\Fan::All,
    )]
    public function destroy(int $id): Response|JsonResponse
    {
        $station = Station::findOrFail($id);
        $this->authorize('delete', $station);

        $usages = $this->stationRepository->getUsageCounts($station);
        if ($usages->isInUse()) {
            return response()->json([
                'message' => 'Station is still in use and cannot be deleted',
                'data' => $usages,
            ], 409);
        }

        $station->delete();

        return response()->noContent();
    }

    /**
     * Merge two stations. The first station will be the one that is kept, the second one will be deleted.
     *
     *
     * @throws AuthorizationException
     */
    #[OA\Operation\Put(
        path: '/v1/station/{oldStationId}/merge/{newStationId}',
        operationId: 'mergeStations',
        description: 'Admin only. Move everything that references the old station to the new one, then delete the old station.',
        summary: 'Merge two stations',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['*']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Stations'],
        parameters: [
            new OA\Parameter(name: 'oldStationId', description: 'ID of the station to merge and delete', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'newStationId', description: 'ID of the station to keep', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The station that was kept',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [new OA\Property(property: 'data', schema: new OA\Schema(ref: '#/components/schemas/StationResource'))],
                ),
            ),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Station not found'),
        ],
    )]
    public function merge(int $oldStationId, int $newStationId): StationResource
    {
        $oldStation = Station::findOrFail($oldStationId);
        $newStation = Station::findOrFail($newStationId);

        // check if user is allowed to update and delete stations - because merging is a combination of both
        $this->authorize('update', $oldStation);
        $this->authorize('delete', $oldStation);

        // do this before the transaction, so new checkins will be created with the new station, if transaction fails
        StationIdentifier::where('station_id', $oldStation->id)->update(['station_id' => $newStation->id]);

        DB::transaction(function () use ($newStation, $oldStation) {
            $this->stationRepository->moveStopoversToStation($oldStation, $newStation);
            $this->stationRepository->moveTripTerminalsToStation($oldStation, $newStation);
            $this->stationRepository->moveEventsToStation($oldStation, $newStation);
            $this->stationRepository->moveEventSuggestionsToStation($oldStation, $newStation);
            // all identifiers were moved above, so identifier-bound segment sides are moved here as well
            $this->stationRepository->moveRouteSegmentsToStation($oldStation, $newStation);
            $this->stationRepository->moveHomeUsersToStation($oldStation, $newStation);

            $oldStation->delete();

            if ($newStation->isDirty()) {
                $newStation->save();
            }
        });

        $logMessage = 'Merged station ' . $oldStation->name . ' (' . $oldStation->id . ') into ' . $newStation->name . ' (' . $newStation->id . ')';
        activity()->causedBy(auth()->user())
            ->performedOn($oldStation)
            ->log($logMessage);
        activity()->causedBy(auth()->user())
            ->performedOn($newStation)
            ->log($logMessage);

        return new StationResource($newStation);
    }

    #[OA\Operation\Patch(
        path: '/v1/stations/{id}',
        operationId: 'updateStation',
        description: 'Admin only. Update a station\'s name, coordinates, or time offset.',
        summary: 'Update a station',
        tags: ['Stations'],
    )]
    #[OA\Operation\Put(
        path: '/v1/stations/{id}',
        operationId: 'putStation',
        description: 'Admin only. Update a station\'s name, coordinates, or time offset.',
        summary: 'Update a station',
        tags: ['Stations'],
    )]
    #[OA\Operation\Patch(
        path: '/v1/station/{id}',
        operationId: 'updateStationLegacy',
        description: 'Admin only. Update a station\'s name, coordinates, or time offset.',
        summary: 'Update a station',
        tags: ['Stations'],
    )]
    #[OA\Operation\Put(
        path: '/v1/station/{id}',
        operationId: 'putStationLegacy',
        description: 'Admin only. Update a station\'s name, coordinates, or time offset.',
        summary: 'Update a station',
        tags: ['Stations'],
    )]
    #[OA\Security\Requirement(scheme: 'passport', scopes: ['*'], fan: OA\Fan::All)]
    #[OA\Security\Requirement(scheme: 'token', fan: OA\Fan::All)]
    #[OA\RequestBody(
        content: new OA\MediaType\Json(
            properties: [
                new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', maxLength: 255, nullable: true)),
                new OA\Property(property: 'latitude', schema: new OA\Schema(type: 'number', format: 'float', minimum: -90, maximum: 90, nullable: true)),
                new OA\Property(property: 'longitude', schema: new OA\Schema(type: 'number', format: 'float', minimum: -180, maximum: 180, nullable: true)),
                new OA\Property(property: 'time_offset', schema: new OA\Schema(type: 'integer', nullable: true)),
            ],
        ),
        fan: OA\Fan::All,
    )]
    #[OA\Parameter(name: 'id', description: 'Station ID', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), fan: OA\Fan::All)]
    #[OA\Response(
        response: 200,
        description: 'Updated station',
        content: new OA\MediaType\Json(
            required: ['data'],
            properties: [new OA\Property(property: 'data', schema: new OA\Schema(ref: '#/components/schemas/StationResource'))],
        ),
        fan: OA\Fan::All,
    )]
    #[OA\Response(response: 403, description: 'Forbidden', fan: OA\Fan::All)]
    #[OA\Response(response: 404, description: 'Station not found', fan: OA\Fan::All)]
    #[OA\Response(response: 422, description: 'Validation error', fan: OA\Fan::All)]
    public function update(Request $request, int $id): StationResource
    {
        $station = Station::findOrFail($id);
        $this->authorize('update', $station);

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'time_offset' => ['nullable', 'numeric'],
        ]);

        if (array_key_exists('time_offset', $request->json()->all()) && $request->json('time_offset') === null) {
            $validated['time_offset'] = null;
        }

        $station->update($validated);

        return new StationResource($station);
    }

    #[OA\Operation\Get(
        path: '/v1/stations',
        operationId: 'indexStation',
        description: 'UNSTABLE: Returns stations by fuzzy text, exact identifier, or within a bounding box (BBOX). **CAUTION:** Slashes in {query} must be replaced (e.g. with %20).',
        summary: 'Search for stations',
        tags: ['Checkin'],
    )]
    #[OA\Operation\Get(
        path: '/v1/station',
        operationId: 'indexStationLegacy',
        description: 'UNSTABLE: Returns stations by fuzzy text, exact identifier, or within a bounding box (BBOX). **CAUTION:** Slashes in {query} must be replaced (e.g. with %20).',
        summary: 'Search for stations',
        tags: ['Checkin'],
    )]
    #[OA\Security\Requirement(scheme: 'passport', scopes: ['create-statuses'], fan: OA\Fan::All)]
    #[OA\Security\Requirement(scheme: 'token', fan: OA\Fan::All)]
    #[OA\Parameter(
        name: 'query',
        description: 'Fuzzy station search',
        in: 'query',
        schema: new OA\Schema(type: 'string', maxLength: 255),
        example: 'Karlsruhe Hbf',
        fan: OA\Fan::All,
    )]
    #[OA\Parameter(
        name: 'identifier_provider',
        description: 'Identifier provider for exact lookup',
        in: 'query',
        schema: new OA\Schema(type: 'string', enum: ['ibnr', 'transitous']),
        example: 'ibnr',
        fan: OA\Fan::All,
    )]
    #[OA\Parameter(
        name: 'identifier',
        description: 'Station identifier for exact lookup',
        in: 'query',
        schema: new OA\Schema(type: 'string', maxLength: 255),
        example: '8000191',
        fan: OA\Fan::All,
    )]
    #[OA\Parameter(
        name: 'min_lat',
        description: 'Minimum latitude of BBOX (WGS84, -90..90)',
        in: 'query',
        schema: new OA\Schema(type: 'number', format: 'float'),
        example: 48.90,
        fan: OA\Fan::All,
    )]
    #[OA\Parameter(
        name: 'max_lat',
        description: 'Maximum latitude of BBOX (WGS84, -90..90)',
        in: 'query',
        schema: new OA\Schema(type: 'number', format: 'float'),
        example: 49.10,
        fan: OA\Fan::All,
    )]
    #[OA\Parameter(
        name: 'min_lon',
        description: 'Minimum longitude of BBOX (WGS84, -180..180)',
        in: 'query',
        schema: new OA\Schema(type: 'number', format: 'float'),
        example: 8.20,
        fan: OA\Fan::All,
    )]
    #[OA\Parameter(
        name: 'max_lon',
        description: 'Maximum longitude of BBOX (WGS84, -180..180)',
        in: 'query',
        schema: new OA\Schema(type: 'number', format: 'float'),
        example: 8.60,
        fan: OA\Fan::All,
    )]
    #[OA\Parameter(
        name: 'limit',
        description: 'Maximum number of results for the bounding-box query (capped at 1000).',
        in: 'query',
        schema: new OA\Schema(type: 'integer', maximum: 1000, minimum: 1),
        example: 50,
        fan: OA\Fan::All,
    )]
    #[OA\Parameter(
        name: 'withIdentifiers',
        description: 'Include station identifiers in the response.',
        in: 'query',
        schema: new OA\Schema(type: 'boolean'),
        fan: OA\Fan::All,
    )]
    #[OA\Response(
        response: 200,
        description: 'successful operation',
        content: new OA\MediaType\Json(
            required: ['data'],
            properties: [
                new OA\Property(
                    property: 'data',
                    schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/StationResource')),
                ),
            ],
        ),
        fan: OA\Fan::All,
    )]
    #[OA\Response(response: 401, description: 'Unauthorized', fan: OA\Fan::All)]
    #[OA\Response(response: 404, description: 'Station not found', fan: OA\Fan::All)]
    #[OA\Response(
        response: 503,
        description: 'There has been an error with our data provider',
        fan: OA\Fan::All,
    )]
    public function index(Request $request): AnonymousResourceCollection|JsonResponse
    {
        $validated = $request->validate([
            // option 1: fuzzy search
            'query' => ['required_without_all:identifier,identifier_provider,min_lat,max_lat,min_lon,max_lon', 'string', 'max:255'],

            // option 2: exact search per Identifier
            'identifier_provider' => ['required_without_all:query,min_lat,max_lat,min_lon,max_lon', 'string', 'in:ibnr,transitous'],
            'identifier' => ['required_without_all:query,min_lat,max_lat,min_lon,max_lon', 'string', 'max:255'],

            // option 3: BBOX-Koordinaten
            'min_lat' => ['sometimes', 'numeric', 'between:-90,90'],
            'max_lat' => ['sometimes', 'numeric', 'between:-90,90'],
            'min_lon' => ['sometimes', 'numeric', 'between:-180,180'],
            'max_lon' => ['sometimes', 'numeric', 'between:-180,180'],

            'limit' => ['sometimes', 'integer', 'min:1', 'max:1000'],
        ]);

        $withIdentifiers = $request->boolean('withIdentifiers');

        $hasAnyBboxParam = $request->filled('min_lat') || $request->filled('max_lat') || $request->filled('min_lon') || $request->filled('max_lon');

        if ($hasAnyBboxParam) {
            $request->validate([
                'min_lat' => ['required', 'numeric', 'between:-90,90'],
                'max_lat' => ['required', 'numeric', 'between:-90,90'],
                'min_lon' => ['required', 'numeric', 'between:-180,180'],
                'max_lon' => ['required', 'numeric', 'between:-180,180'],
            ]);

            $minLat = (float) $request->input('min_lat');
            $maxLat = (float) $request->input('max_lat');
            $minLon = (float) $request->input('min_lon');
            $maxLon = (float) $request->input('max_lon');

            // make sure min < max
            if ($minLat > $maxLat) {
                [$minLat, $maxLat] = [$maxLat, $minLat];
            }
            if ($minLon > $maxLon) {
                [$minLon, $maxLon] = [$maxLon, $minLon];
            }

            $limit = min(max((int) $request->input('limit', 250), 1), 1000);

            // get stations within BBOX from database
            $query = Station::whereBetween('latitude', [$minLat, $maxLat])
                ->whereBetween('longitude', [$minLon, $maxLon])
                ->orderByDesc('relevance')
                ->orderBy('name')
                ->limit($limit);

            if ($withIdentifiers) {
                $query->with('stationIdentifiers');
            }

            return StationResource::collection($query->get());
        }

        // fuzzy search
        if (array_key_exists('query', $validated)) {
            $stations = new EloquentCollection($this->stationService->search($validated['query']));

            if ($withIdentifiers) {
                $stations->loadMissing('stationIdentifiers');
            }

            return StationResource::collection($stations);
        }

        // exact search by identifier
        $identifier = $validated['identifier'] ?? null;
        $provider = $validated['identifier_provider'] ?? null;
        $station = null;

        if ($provider === 'ibnr') {
            $station = $this->stationRepository->getStationByIbnr($identifier);
        }

        if ($provider === 'transitous') {
            try {
                $station = $this->stationRepository->getStationByIdentifier(
                    $identifier,
                    StationIdentifierType::MOTIS,
                    $provider
                ) ?? (new Motis(DataProvider::TRANSITOUS))->fetchStationFromApi($identifier);
            } catch (\Exception $e) {
                report($e);
                Log::error('Error fetching station from Transitous: ' . $e->getMessage());

                return $this->sendError('Error fetching station from Transitous', 503);
            }
        }

        if (!$station) {
            return response()->json(null, 404);
        }

        if ($withIdentifiers) {
            $station->loadMissing('stationIdentifiers');
        }

        return StationResource::collection([new StationResource($station)]);
    }

    #[OA\Operation\Get(
        path: '/v1/stations/{id}',
        operationId: 'showStation',
        description: 'This request returns a single station object',
        summary: 'Show station',
        tags: ['Checkin'],
    )]
    #[OA\Operation\Get(
        path: '/v1/station/{id}',
        operationId: 'showStationLegacy',
        description: 'This request returns a single station object',
        summary: 'Show station',
        tags: ['Checkin'],
    )]
    #[OA\Security\Requirement(scheme: 'passport', scopes: ['create-statuses'], fan: OA\Fan::All)]
    #[OA\Security\Requirement(scheme: 'token', fan: OA\Fan::All)]
    #[OA\Parameter(
        name: 'id',
        description: 'UUID of the station. The legacy Träwelling-ID is still accepted.',
        in: 'path',
        required: true,
        example: '00000000-0000-0000-0000-000000000000',
        fan: OA\Fan::All,
    )]
    #[OA\Parameter(
        name: 'withIdentifiers',
        description: 'Include station identifiers in the response.',
        in: 'query',
        schema: new OA\Schema(type: 'boolean'),
        fan: OA\Fan::All,
    )]
    #[OA\Response(
        response: 200,
        description: 'successful operation',
        content: new OA\MediaType\Json(
            required: ['data'],
            properties: [
                new OA\Property(
                    property: 'data',
                    schema: new OA\Schema(ref: '#/components/schemas/StationResource', type: 'object'),
                ),
            ],
        ),
        fan: OA\Fan::All,
    )]
    #[OA\Response(response: 401, description: 'Unauthorized', fan: OA\Fan::All)]
    #[OA\Response(response: 404, description: self::OA_DESC_NOT_FOUND, fan: OA\Fan::All)]
    #[OA\Response(
        response: 503,
        description: 'There has been an error with our data provider',
        fan: OA\Fan::All,
    )]
    public function show(Request $request, string $id): JsonResponse
    {
        $station = $this->stationRepository->getByIdOrUuid($id);

        if ($station === null) {
            return $this->sendError('The station could not be found');
        }

        if ($request->boolean('withIdentifiers')) {
            $station->loadMissing('stationIdentifiers');
        }

        return $this->sendResponse(new StationResource($station));
    }
}
