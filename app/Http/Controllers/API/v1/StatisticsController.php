<?php

namespace App\Http\Controllers\API\v1;

use App\Dto\GeoJson\Feature;
use App\Dto\GeoJson\FeatureCollection;
use App\Helpers\CacheKey;
use App\Http\Controllers\Backend\LeaderboardController as LeaderboardBackend;
use App\Http\Controllers\Backend\StatisticController as StatisticBackend;
use App\Http\Controllers\Backend\Stats\DailyStatsController;
use App\Http\Controllers\Backend\Support\LocationController;
use App\Http\Requests\StatisticsFavoritesRequest;
use App\Http\Requests\StatisticsGlobalRequest;
use App\Http\Requests\StatisticsPeriodRequest;
use App\Http\Requests\StatisticsPersonalRequest;
use App\Http\Resources\EventResource;
use App\Http\Resources\LeaderboardUserResource;
use App\Http\Resources\OperatorResource;
use App\Http\Resources\StatisticsGlobalData;
use App\Http\Resources\StatisticsTravelPurposeResource;
use App\Http\Resources\StatusResource;
use App\Models\Status;
use App\Models\User;
use App\Services\Statistics\StatisticsService;
use Carbon\Carbon;
use Closure;
use DateTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use OpenApi\Spec as OA;

class StatisticsController extends Controller
{
    private static string $cacheRetentionConfigKey = 'trwl.cache.leaderboard-retention-seconds';

    private LeaderboardBackend $leaderboardBackend;

    public function __construct(LeaderboardBackend $leaderboard, private readonly StatisticsService $statisticsService)
    {
        $this->leaderboardBackend = $leaderboard;
    }

    #[OA\Operation\Get(
        path: '/v1/leaderboard',
        operationId: 'getLeaderboard',
        summary: '[Auth optional] Get array of 20 best users',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statistics']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Leaderboard'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/LeaderboardUserResource')),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 404, description: 'No Event found for this id'),
        ],
    )]
    public function leaderboard(): AnonymousResourceCollection
    {
        return LeaderboardUserResource::collection($this->leaderboardBackend->getCachedGlobalLeaderboard());
    }

    #[OA\Operation\Get(
        path: '/v1/leaderboard/distance',
        operationId: 'getLeaderboardByDistance',
        summary: '[Auth optional] Get leaderboard array sorted by distance',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statistics']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Leaderboard'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/LeaderboardUserResource')),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 404, description: 'No Event found for this id'),
        ],
    )]
    public function leaderboardByDistance(): AnonymousResourceCollection
    {
        return LeaderboardUserResource::collection($this->leaderboardBackend->getCachedDistanceLeaderboard());
    }

    #[OA\Operation\Get(
        path: '/v1/leaderboard/friends',
        operationId: 'getLeaderboardByFriends',
        summary: 'Get friends-leaderboard array sorted',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statistics']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Leaderboard'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/LeaderboardUserResource')),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 404, description: 'No Event found for this id'),
        ],
    )]
    public function leaderboardFriends(): AnonymousResourceCollection
    {
        return LeaderboardUserResource::collection($this->leaderboardBackend->getCachedFriendsLeaderboard());
    }

    #[OA\Operation\Get(
        path: '/v1/leaderboard/{month}',
        operationId: 'getMonthlyLeaderboard',
        summary: '[Auth optional] Get leaderboard array for a specific month',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statistics']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Leaderboard'],
        parameters: [
            new OA\Parameter(
                name: 'month',
                description: 'Month for the complete leaderboard in Format `YYYY-MM`',
                in: 'path',
                schema: new OA\Schema(type: 'string'),
                example: '2022-04',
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
                            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/LeaderboardUserResource')),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 404, description: 'No Event found for this id'),
        ],
    )]
    public function leaderboardForMonth(string $date): AnonymousResourceCollection
    {
        try {
            $date = Carbon::parse($date);
        } catch (\Exception) {
            abort(400);
        }

        return LeaderboardUserResource::collection($this->leaderboardBackend->getCachedMonthlyLeaderboard($date));
    }

    #[OA\Operation\Get(
        path: '/v1/statistics',
        operationId: 'getStatistics',
        summary: 'Get personal statistics for a date range of at most 731 days, by default the last 4 weeks',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statistics']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Statistics'],
        parameters: [
            new OA\Parameter(
                name: 'from',
                description: 'Start date for the statistics',
                in: 'query',
                example: '2021-01-01T00:00:00.000Z',
            ),
            new OA\Parameter(
                name: 'until',
                description: 'End date for the statistics',
                in: 'query',
                example: '2021-02-01T00:00:00.000Z',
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
                            schema: new OA\Schema(properties: [
                                new OA\Property(
                                    property: 'purpose',
                                    schema: new OA\Schema(description: 'The purpose of travel', type: 'array', items: new OA\Schema\Items(
                                        properties: [
                                            new OA\Property(
                                                property: 'name',
                                                schema: new OA\Schema(ref: '#/components/schemas/Business'),
                                            ),
                                            new OA\Property(
                                                property: 'count',
                                                schema: new OA\Schema(type: 'integer', example: 11),
                                            ),
                                            new OA\Property(
                                                property: 'duration',
                                                schema: new OA\Schema(description: 'Duration in minutes', type: 'integer', example: 425),
                                            ),
                                        ],
                                    )),
                                ),
                                new OA\Property(
                                    property: 'categories',
                                    schema: new OA\Schema(description: 'The categories of the travel', type: 'array', items: new OA\Schema\Items(
                                        properties: [
                                            new OA\Property(
                                                property: 'name',
                                                schema: new OA\Schema(ref: '#/components/schemas/HafasTravelType'),
                                            ),
                                            new OA\Property(
                                                property: 'count',
                                                schema: new OA\Schema(type: 'integer', example: 11),
                                            ),
                                            new OA\Property(
                                                property: 'duration',
                                                schema: new OA\Schema(description: 'Duration in minutes', type: 'integer', example: 425),
                                            ),
                                        ],
                                    )),
                                ),
                                new OA\Property(
                                    property: 'operators',
                                    schema: new OA\Schema(description: 'The operators of the means of transport', type: 'array', items: new OA\Schema\Items(
                                        properties: [
                                            new OA\Property(
                                                property: 'name',
                                                schema: new OA\Schema(example: 'Gertruds Verkehrsgesellschaft mbH'),
                                            ),
                                            new OA\Property(
                                                property: 'count',
                                                schema: new OA\Schema(type: 'integer', example: 10),
                                            ),
                                            new OA\Property(
                                                property: 'duration',
                                                schema: new OA\Schema(description: 'Duration in minutes', type: 'integer', example: 424),
                                            ),
                                        ],
                                    )),
                                ),
                                new OA\Property(
                                    property: 'time',
                                    schema: new OA\Schema(description: 'Shows the daily travel volume', type: 'array', items: new OA\Schema\Items(
                                        properties: [
                                            new OA\Property(
                                                property: 'date',
                                                schema: new OA\Schema(type: 'string', example: '2021-01-01T00:00:00.000Z'),
                                            ),
                                            new OA\Property(
                                                property: 'count',
                                                schema: new OA\Schema(type: 'integer', example: 10),
                                            ),
                                            new OA\Property(
                                                property: 'duration',
                                                schema: new OA\Schema(description: 'Duration in minutes', type: 'integer', example: 424),
                                            ),
                                        ],
                                    )),
                                ),
                            ], type: 'object'),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ],
    )]
    public function getPersonalStatistics(StatisticsPersonalRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $from = isset($validated['from']) ? Carbon::parse($validated['from']) : Carbon::now()->subWeeks(4);
        $until = isset($validated['until']) ? Carbon::parse($validated['until']) : Carbon::now();

        $purposes = StatisticsTravelPurposeResource::collection(
            StatisticBackend::getTravelPurposes(user: auth()->user(), from: $from, until: $until)
        );
        $categories = StatisticBackend::getTopTravelCategoryByUser(user: auth()->user(), from: $from, until: $until);
        $operators = StatisticBackend::getTopTripOperatorByUser(user: auth()->user(), from: $from, until: $until);
        $travelTime = StatisticBackend::getDailyTravelTimeByUser(user: auth()->user(), from: $from, until: $until);

        $returnData = [
            'purpose' => $purposes,
            'categories' => $categories,
            'operators' => $operators,
            'time' => $travelTime->map(function (Collection $row) {
                return [
                    'date' => $row->date->toDateString(),
                    'count' => $row->count,
                    'duration' => $row->duration,
                ];
            }),
        ];

        $additionalData = [
            'meta' => [
                'from' => $from,
                'until' => $until,
            ],
        ];

        return $this->sendResponse(data: $returnData, additional: $additionalData);
    }

    #[OA\Operation\Get(
        path: '/v1/statistics/daily/{date}',
        operationId: 'getDailyStatistics',
        description: 'Returns all statuses and statistics for the requested day',
        summary: 'Get statistics and statuses of one day',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statistics']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Statistics'],
        parameters: [
            new OA\Parameter(
                name: 'date',
                description: 'Date for the statistics in Format `YYYY-MM-DD`',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'string'),
                example: '2024-04-09',
            ),
            new OA\Parameter(
                name: 'timezone',
                description: 'Timezone for the date. If not set, the user\'s timezone will be used.',
                in: 'query',
                schema: new OA\Schema(type: 'string'),
                example: 'Europe/Berlin',
            ),
            new OA\Parameter(
                name: 'withPolylines',
                description: 'If this parameter is set, the polylines will be returned as well. Otherwise attribute is null.',
                in: 'query',
                schema: new OA\Schema(type: 'boolean'),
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
                            schema: new OA\Schema(properties: [
                                new OA\Property(
                                    property: 'statuses',
                                    schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/StatusResource')),
                                ),
                                new OA\Property(
                                    property: 'polylines',
                                    schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/FeatureCollection')),
                                ),
                                new OA\Property(
                                    property: 'totalDistance',
                                    schema: new OA\Schema(type: 'integer', example: '74026'),
                                ),
                                new OA\Property(
                                    property: 'totalDuration',
                                    schema: new OA\Schema(type: 'integer', example: '4711'),
                                ),
                                new OA\Property(
                                    property: 'totalPoints',
                                    schema: new OA\Schema(type: 'integer', example: '42'),
                                ),
                                new OA\Property(
                                    property: 'prevDate',
                                    schema: new OA\Schema(description: 'Nearest earlier date with check-ins (YYYY-MM-DD), or null.', type: 'string', example: '2024-04-07', nullable: true),
                                ),
                                new OA\Property(
                                    property: 'nextDate',
                                    schema: new OA\Schema(description: 'Nearest later date with check-ins (YYYY-MM-DD), or null.', type: 'string', example: '2024-04-11', nullable: true),
                                ),
                            ], type: 'object'),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 403, description: 'User not authorized to access this'),
            new OA\Response(response: 422, description: self::OA_DESC_UNPROCESSABLE),
        ],
    )]
    public function getPersonalDailyStatistics(Request $request, string $dateString): JsonResponse
    {
        $validated = $request->merge(['date' => $dateString])->validate([
            'date' => ['required', 'date'],
            'withPolylines' => ['nullable', Rule::in(['true', 'false'])],
            'timezone' => [
                'nullable',
                'string',
                Rule::in(DateTimeZone::listIdentifiers()),
            ],
        ]);
        $date = Carbon::parse($validated['date'], $validated['timezone'] ?? auth()->user()->timezone);
        $statuses = DailyStatsController::getStatusesOnDate(auth()->user(), $date);

        $polylines = null;
        if (!empty($validated['withPolylines']) && $validated['withPolylines'] !== 'false') {
            $polylines = collect();
            $statuses->each(function (Status $status) use (&$polylines) {
                $polylines->add(new Feature(LocationController::forStatus($status)->getMapLines(), statusId: $status->id));
            });
            $featureCollection = new FeatureCollection($polylines);
        }

        $prevDate = DailyStatsController::getPrevDateWithStatuses(auth()->user(), $date);
        $nextDate = DailyStatsController::getNextDateWithStatuses(auth()->user(), $date);

        return $this->sendResponse([
            'statuses' => StatusResource::collection($statuses),
            'polylines' => $polylines && count($polylines) ? $featureCollection : null,
            'totalDistance' => $statuses->sum('checkin.distance'),
            'totalDuration' => $statuses->sum('checkin.duration'),
            'totalPoints' => $statuses->sum('checkin.points'),
            'prevDate' => $prevDate?->format('Y-m-d'),
            'nextDate' => $nextDate?->format('Y-m-d'),
        ]);
    }

    #[OA\Operation\Get(
        path: '/v1/statistics/global',
        operationId: 'getGlobalStatistics',
        summary: 'Get global statistics for a date range of at most 365 days, by default the last 4 weeks',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statistics']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Statistics'],
        parameters: [
            new OA\Parameter(name: 'from', description: 'Start date', in: 'query', example: '2024-01-01'),
            new OA\Parameter(name: 'until', description: 'End date', in: 'query', example: '2024-12-31'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data', 'meta'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(ref: '#/components/schemas/StatisticsGlobalData', type: 'object'),
                        ),
                        new OA\Property(
                            property: 'meta',
                            schema: new OA\Schema(required: ['from', 'until'], properties: [
                                new OA\Property(property: 'from', schema: new OA\Schema(example: '2021-01-01T00:00:00.000000Z')),
                                new OA\Property(property: 'until', schema: new OA\Schema(example: '2021-02-01T00:00:00.000000Z')),
                            ], type: 'object'),
                        ),
                    ],
                ),
            ),
        ],
    )]
    public function getGlobalStatistics(StatisticsGlobalRequest $request): JsonResponse
    {
        $from = $request->from();
        $until = $request->until();

        $globalStats = Cache::remember(
            key: CacheKey::getGlobalStatsKey($from, $until),
            ttl: config('trwl.cache.global-statistics-retention-seconds'), // 1 hour
            callback: fn () => $this->statisticsService->getGlobalStats($from, $until)
        );

        $additionalData = [
            'meta' => [
                'from' => $from,
                'until' => $until,
            ],
        ];

        return $this->sendResponse(data: new StatisticsGlobalData($globalStats), additional: $additionalData);
    }

    #[OA\Operation\Get(
        path: '/v1/statistics/overview',
        operationId: 'getStatisticsOverview',
        summary: 'Get a summary of personal statistics for a date range',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statistics']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Statistics'],
        parameters: [
            new OA\Parameter(name: 'from', description: 'Start date', in: 'query', example: '2024-01-01'),
            new OA\Parameter(name: 'until', description: 'End date', in: 'query', example: '2024-12-31'),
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
                            schema: new OA\Schema(properties: [
                                new OA\Property(property: 'summary',
                                    schema: new OA\Schema(properties: [
                                        new OA\Property(property: 'total_checkins', schema: new OA\Schema(type: 'integer', example: 42)),
                                        new OA\Property(property: 'active_days', schema: new OA\Schema(type: 'integer', example: 15)),
                                        new OA\Property(property: 'total_distance_km', schema: new OA\Schema(type: 'number', format: 'float', example: 1234.56)),
                                        new OA\Property(property: 'mean_distance_km', schema: new OA\Schema(type: 'number', format: 'float', example: 29.39)),
                                        new OA\Property(property: 'totalDurationMinutes', schema: new OA\Schema(type: 'integer', example: 2345)),
                                        new OA\Property(property: 'totalArrivalDelayMinutes', schema: new OA\Schema(type: 'integer', example: 87)),
                                        new OA\Property(property: 'totalPunctualArrivals', schema: new OA\Schema(description: 'Arrivals at most 5 minutes late', type: 'integer', example: 30)),
                                        new OA\Property(property: 'totalArrivalsWithActualTime', schema: new OA\Schema(description: 'Arrivals with a real-time or manually entered arrival time', type: 'integer', example: 38)),
                                        new OA\Property(property: 'totalOperators', schema: new OA\Schema(type: 'integer', example: 4)),
                                        new OA\Property(property: 'totalOperatorsWithoutWikidata', schema: new OA\Schema(type: 'integer', example: 1)),
                                        new OA\Property(property: 'totalLines', schema: new OA\Schema(type: 'integer', example: 12)),
                                        new OA\Property(property: 'totalStations', schema: new OA\Schema(type: 'integer', example: 18)),
                                        new OA\Property(property: 'totalEvents', schema: new OA\Schema(type: 'integer', example: 2)),
                                        new OA\Property(property: 'longest_checkin_by_distance', schema: new OA\Schema(ref: StatusResource::class, nullable: true)),
                                        new OA\Property(property: 'shortest_checkin_by_distance', schema: new OA\Schema(ref: StatusResource::class, nullable: true)),
                                        new OA\Property(property: 'longest_checkin_by_duration', schema: new OA\Schema(ref: StatusResource::class, nullable: true)),
                                        new OA\Property(property: 'shortest_checkin_by_duration', schema: new OA\Schema(ref: StatusResource::class, nullable: true)),
                                    ], type: 'object'),
                                ),
                            ], type: 'object'),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ],
    )]
    public function getOverview(StatisticsPeriodRequest $request): JsonResponse
    {
        $from = $request->from();
        $until = $request->until();

        /** @var User $user */
        $user = auth()->user();

        $cacheKey = CacheKey::getUserStatisticsKey($user, 'overview', $from->toDateString(), $until->toDateString());
        $data = Cache::remember($cacheKey, 3600, function () use ($user, $from, $until) {
            $summary = $this->statisticsService->getSummary($user, $from, $until);

            $toStatusResource = $this->statusResolver([
                $summary['longest_checkin_by_distance'],
                $summary['shortest_checkin_by_distance'],
                $summary['longest_checkin_by_duration'],
                $summary['shortest_checkin_by_duration'],
            ]);

            $summary['longest_checkin_by_distance'] = $toStatusResource($summary['longest_checkin_by_distance']);
            $summary['shortest_checkin_by_distance'] = $toStatusResource($summary['shortest_checkin_by_distance']);
            $summary['longest_checkin_by_duration'] = $toStatusResource($summary['longest_checkin_by_duration']);
            $summary['shortest_checkin_by_duration'] = $toStatusResource($summary['shortest_checkin_by_duration']);

            return ['summary' => $summary];
        });

        return $this->sendResponse(data: $data);
    }

    #[OA\Operation\Get(
        path: '/v1/statistics/history',
        operationId: 'getStatisticsHistory',
        summary: 'Get all-time checkin counts and distances grouped by year, month, and week',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statistics']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Statistics'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(properties: [
                                new OA\Property(property: 'yearly', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(
                                    properties: [
                                        new OA\Property(property: 'period', schema: new OA\Schema(type: 'string', example: '2024')),
                                        new OA\Property(property: 'period_type', schema: new OA\Schema(type: 'string', example: 'year')),
                                        new OA\Property(property: 'checkin_count', schema: new OA\Schema(type: 'integer', example: 42)),
                                        new OA\Property(property: 'distance_km', schema: new OA\Schema(type: 'number', format: 'float', example: 1234.56)),
                                    ],
                                ))),
                                new OA\Property(property: 'monthly', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items())),
                                new OA\Property(property: 'weekly', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items())),
                            ], type: 'object'),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ],
    )]
    public function getHistory(): JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();

        $cacheKey = CacheKey::getUserStatisticsKey($user, 'history');
        $data = Cache::remember($cacheKey, 21600, fn () => $this->statisticsService->getHistory($user));

        return $this->sendResponse(data: $data);
    }

    #[OA\Operation\Get(
        path: '/v1/statistics/favorites',
        operationId: 'getStatisticsFavorites',
        summary: 'Get favorite stations, lines, routes and operators for a date range',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statistics']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Statistics'],
        parameters: [
            new OA\Parameter(name: 'from', in: 'query', description: 'Start date', example: '2024-01-01'),
            new OA\Parameter(name: 'until', in: 'query', description: 'End date', example: '2024-12-31'),
            new OA\Parameter(
                name: 'order',
                description: 'Sort order of lines, routes and operators',
                in: 'query',
                schema: new OA\Schema(type: 'string', default: 'count', enum: ['count', 'distance', 'duration']),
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
                            schema: new OA\Schema(properties: [
                                new OA\Property(property: 'stations', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(
                                    properties: [
                                        new OA\Property(property: 'station_id', schema: new OA\Schema(type: 'integer', example: 1)),
                                        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Frankfurt Hbf')),
                                        new OA\Property(property: 'count', schema: new OA\Schema(type: 'integer', example: 12)),
                                    ],
                                ))),
                                new OA\Property(property: 'lines', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(
                                    properties: [
                                        new OA\Property(property: 'linename', schema: new OA\Schema(type: 'string', example: 'RE 1')),
                                        new OA\Property(property: 'number', schema: new OA\Schema(type: 'string', example: 'RE 1', nullable: true)),
                                        new OA\Property(property: 'operator', schema: new OA\Schema(ref: OperatorResource::class, nullable: true)),
                                        new OA\Property(property: 'count', schema: new OA\Schema(type: 'integer', example: 8)),
                                        new OA\Property(property: 'distance_km', schema: new OA\Schema(type: 'number', format: 'float', example: 412.5)),
                                        new OA\Property(property: 'durationMinutes', schema: new OA\Schema(type: 'integer', example: 320)),
                                    ],
                                ))),
                                new OA\Property(property: 'routes', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(
                                    properties: [
                                        new OA\Property(property: 'origin_id', schema: new OA\Schema(type: 'integer', example: 1)),
                                        new OA\Property(property: 'origin', schema: new OA\Schema(type: 'string', example: 'Frankfurt Hbf')),
                                        new OA\Property(property: 'destination_id', schema: new OA\Schema(type: 'integer', example: 2)),
                                        new OA\Property(property: 'destination', schema: new OA\Schema(type: 'string', example: 'Mainz Hbf')),
                                        new OA\Property(property: 'count', schema: new OA\Schema(type: 'integer', example: 5)),
                                        new OA\Property(property: 'distance_km', schema: new OA\Schema(type: 'number', format: 'float', example: 190.3)),
                                        new OA\Property(property: 'durationMinutes', schema: new OA\Schema(type: 'integer', example: 175)),
                                    ],
                                ))),
                                new OA\Property(property: 'operators', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(
                                    properties: [
                                        new OA\Property(property: 'operatorId', schema: new OA\Schema(type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000')),
                                        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'DB Regio Bayern')),
                                        new OA\Property(property: 'wikidataId', schema: new OA\Schema(type: 'string', example: 'Q1152076', nullable: true)),
                                        new OA\Property(property: 'count', schema: new OA\Schema(type: 'integer', example: 21)),
                                        new OA\Property(property: 'distanceKm', schema: new OA\Schema(type: 'number', format: 'float', example: 980.4)),
                                        new OA\Property(property: 'durationMinutes', schema: new OA\Schema(type: 'integer', example: 760)),
                                    ],
                                ))),
                            ], type: 'object'),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ],
    )]
    public function getFavorites(StatisticsFavoritesRequest $request): JsonResponse
    {
        $from = $request->from();
        $until = $request->until();
        $order = $request->order();

        /** @var User $user */
        $user = auth()->user();

        $cacheKey = CacheKey::getUserStatisticsKey($user, 'favorites', $from->toDateString(), $until->toDateString(), $order->value);
        $data = Cache::remember($cacheKey, 3600, function () use ($user, $from, $until, $order): array {
            $favorites = $this->statisticsService->getFavorites($user, $from, $until, $order);
            $favorites['lines'] = $favorites['lines']->map(static fn (array $line): array => [
                ...$line,
                'operator' => $line['operator'] !== null ? new OperatorResource($line['operator'])->resolve() : null,
            ]);

            return $favorites;
        });

        return $this->sendResponse(data: $data);
    }

    #[OA\Operation\Get(
        path: '/v1/statistics/records',
        operationId: 'getStatisticsRecords',
        summary: 'Get the fastest, slowest, most delayed and most liked check-ins for a date range',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statistics']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Statistics'],
        parameters: [
            new OA\Parameter(name: 'from', in: 'query', description: 'Start date', example: '2024-01-01'),
            new OA\Parameter(name: 'until', in: 'query', description: 'End date', example: '2024-12-31'),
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
                            schema: new OA\Schema(properties: [
                                new OA\Property(property: 'fastest', schema: new OA\Schema(ref: StatusResource::class, nullable: true)),
                                new OA\Property(property: 'slowest', schema: new OA\Schema(ref: StatusResource::class, nullable: true)),
                                new OA\Property(property: 'mostDelayed', schema: new OA\Schema(ref: StatusResource::class, nullable: true)),
                                new OA\Property(property: 'mostLiked', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: StatusResource::class))),
                            ], type: 'object'),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ],
    )]
    public function getRecords(StatisticsPeriodRequest $request): JsonResponse
    {
        $from = $request->from();
        $until = $request->until();

        /** @var User $user */
        $user = auth()->user();

        $cacheKey = CacheKey::getUserStatisticsKey($user, 'records', $from->toDateString(), $until->toDateString());
        $data = Cache::remember($cacheKey, 3600, function () use ($user, $from, $until): array {
            $records = $this->statisticsService->getRecords($user, $from, $until);

            $toStatusResource = $this->statusResolver([
                $records['fastest'],
                $records['slowest'],
                $records['mostDelayed'],
                ...$records['mostLiked'],
            ]);

            return [
                'fastest' => $toStatusResource($records['fastest']),
                'slowest' => $toStatusResource($records['slowest']),
                'mostDelayed' => $toStatusResource($records['mostDelayed']),
                'mostLiked' => array_values(array_filter(array_map($toStatusResource, $records['mostLiked']))),
            ];
        });

        return $this->sendResponse(data: $data);
    }

    #[OA\Operation\Get(
        path: '/v1/statistics/events',
        operationId: 'getStatisticsEvents',
        summary: 'Get the events the user checked in to in a date range',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statistics']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Statistics'],
        parameters: [
            new OA\Parameter(name: 'from', in: 'query', description: 'Start date', example: '2024-01-01'),
            new OA\Parameter(name: 'until', in: 'query', description: 'End date', example: '2024-12-31'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(property: 'data', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(
                            required: ['event', 'count', 'distanceKm', 'durationMinutes'],
                            properties: [
                                new OA\Property(property: 'event', schema: new OA\Schema(ref: EventResource::class)),
                                new OA\Property(property: 'count', schema: new OA\Schema(type: 'integer', example: 4)),
                                new OA\Property(property: 'distanceKm', schema: new OA\Schema(type: 'number', format: 'float', example: 312.4)),
                                new OA\Property(property: 'durationMinutes', schema: new OA\Schema(type: 'integer', example: 245)),
                            ],
                        ))),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ],
    )]
    public function getEvents(StatisticsPeriodRequest $request): JsonResponse
    {
        $from = $request->from();
        $until = $request->until();

        /** @var User $user */
        $user = auth()->user();

        $cacheKey = CacheKey::getUserStatisticsKey($user, 'events', $from->toDateString(), $until->toDateString());
        $data = Cache::remember($cacheKey, 3600, fn (): array => $this->statisticsService
            ->getEvents($user, $from, $until)
            ->map(static fn (array $row): array => [
                ...$row,
                'event' => new EventResource($row['event'])->resolve(),
            ])
            ->all());

        return $this->sendResponse(data: $data);
    }

    /**
     * @param  array<int|null>  $statusIds
     * @return Closure(int|null): (array|null)
     */
    private function statusResolver(array $statusIds): Closure
    {
        $statuses = $this->statisticsService->getStatusesById(array_values(array_filter($statusIds)));

        return static function (?int $statusId) use ($statuses): ?array {
            $status = $statusId !== null ? $statuses->get($statusId) : null;

            return $status !== null ? new StatusResource($status)->resolve() : null;
        };
    }
}
