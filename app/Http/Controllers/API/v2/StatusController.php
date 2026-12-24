<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\v2;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\v2\UpdateStatusRequest;
use App\Http\Resources\v2\StatusResource;
use App\Models\Status;
use App\Repositories\StatusRepository;
use App\Services\Status\StatusEditService;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

class StatusController extends Controller
{
    #[OA\Operation\Get(
        path: '/v2/statuses/{uuid}',
        operationId: 'getStatusV2',
        summary: 'Get a status',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statuses']), new OA\Security\Requirement(scheme: 'token'), new OA\Security\Requirement()],
        tags: ['Status'],
        parameters: [
            new OA\Parameter(name: 'uuid', description: 'UUID of the status', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
            new OA\Parameter(name: 'withIdentifiers', description: 'Include the identifiers of the stations of origin and destination', in: 'query', required: false, schema: new OA\Schema(type: 'boolean')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The status',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [new OA\Property(property: 'data', schema: new OA\Schema(ref: StatusResource::class))],
                ),
            ),
            new OA\Response(response: 403, description: 'The status is not visible to you'),
            new OA\Response(response: 404, description: 'No status with this UUID'),
        ],
    )]
    public function show(Request $request, string $uuid, StatusRepository $statusRepository): StatusResource
    {
        $status = $statusRepository->getByUuid($uuid, withStationIdentifiers: $request->boolean('withIdentifiers'));
        $this->authorize('view', $status);

        return new StatusResource($status);
    }

    #[OA\Operation\Put(
        path: '/v2/statuses/{uuid}',
        operationId: 'updateStatusV2',
        summary: 'Update a status',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['write-statuses']), new OA\Security\Requirement(scheme: 'token')],
        requestBody: new OA\RequestBody(required: true, content: new OA\MediaType\Json(ref: UpdateStatusRequest::class)),
        tags: ['Status'],
        parameters: [
            new OA\Parameter(name: 'uuid', description: 'UUID of the status', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'The updated status',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [new OA\Property(property: 'data', schema: new OA\Schema(ref: StatusResource::class))],
                ),
            ),
            new OA\Response(response: 401, description: 'Not authenticated'),
            new OA\Response(response: 403, description: 'The status belongs to another user'),
            new OA\Response(response: 404, description: 'No status with this UUID'),
            new OA\Response(response: 422, description: 'Invalid or incomplete request body'),
        ],
    )]
    public function update(UpdateStatusRequest $request, Status $status, StatusEditService $statusEditService): StatusResource
    {
        $this->authorize('update', $status);

        return new StatusResource($statusEditService->updateStatus(
            status: $status,
            body: $request->body(),
            business: $request->business(),
            visibility: $request->visibility(),
            event: $request->event(),
            origin: $request->origin(),
            destination: $request->destination(),
            manualDeparture: $request->manualDeparture(),
            manualArrival: $request->manualArrival(),
        ));
    }
}
