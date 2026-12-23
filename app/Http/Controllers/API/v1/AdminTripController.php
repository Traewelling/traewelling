<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\v1;

use App\Http\Resources\AdminTripResource;
use App\Jobs\RefreshPolyline;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use OpenApi\Spec as OA;

class AdminTripController extends Controller
{
    #[OA\Operation\Get(
        path: '/v1/admin/trips',
        operationId: 'getAdminTrips',
        description: 'Admin only. Returns a cursor-paginated list of all trips with checkin counts.',
        summary: 'List trips',
        security: [new OA\Security\Requirement(scheme: 'passport'), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Admin'],
        parameters: [
            new OA\Parameter(name: 'cursor', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Paginated list of trips',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(property: 'data', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: AdminTripResource::class))),
                    ],
                ),
            ),
            new OA\Response(response: 403, description: 'Forbidden'),
        ],
    )]
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('adminViewAny', Trip::class);

        $trips = Trip::with(['originStation', 'destinationStation', 'operator', 'user'])
            ->withCount('checkins')
            ->orderByDesc('created_at')
            ->cursorPaginate(50);

        return AdminTripResource::collection($trips);
    }

    #[OA\Operation\Get(
        path: '/v1/admin/trips/{id}',
        operationId: 'getAdminTrip',
        description: 'Admin only. Returns full trip details including stopovers with route segment info and checkins.',
        summary: 'Get trip details',
        security: [new OA\Security\Requirement(scheme: 'passport'), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Admin'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Trip details',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [new OA\Property(property: 'data', schema: new OA\Schema(ref: AdminTripResource::class))],
                ),
            ),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Not found'),
        ],
    )]
    public function show(int $id): AdminTripResource|JsonResponse
    {
        $this->authorize('adminViewAny', Trip::class);

        $trip = Trip::with([
            'originStation',
            'destinationStation',
            'operator',
            'user',
            'stopovers.station',
            'stopovers.routeSegment',
            'checkins.status.user',
            'checkins.status.checkin.originStopover.station',
            'checkins.status.checkin.destinationStopover.station',
            'checkins.status.checkin.trip.stopovers.station',
            'checkins.status.checkin.trip.stopovers.stationIdentifier',
        ])->withCount('checkins')->findOrFail($id);

        return new AdminTripResource($trip);
    }

    #[OA\Operation\Post(
        path: '/v1/admin/trips/{id}/reroute',
        operationId: 'rerouteAdminTrip',
        description: 'Admin only. Dispatches a background job to recalculate the polyline for the given trip.',
        summary: 'Dispatch reroute job',
        security: [new OA\Security\Requirement(scheme: 'passport'), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Admin'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Job dispatched'),
            new OA\Response(response: 403, description: 'Forbidden'),
            new OA\Response(response: 404, description: 'Not found'),
        ],
    )]
    public function reroute(int $id): Response|JsonResponse
    {
        $this->authorize('adminViewAny', Trip::class);

        $trip = Trip::findOrFail($id);
        RefreshPolyline::dispatch($trip);

        return response()->noContent();
    }
}
