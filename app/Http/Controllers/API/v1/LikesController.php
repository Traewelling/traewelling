<?php

namespace App\Http\Controllers\API\v1;

use App\Exceptions\RateLimitExceededException;
use App\Exceptions\StatusAlreadyLikedException;
use App\Http\Controllers\StatusController as StatusBackend;
use App\Http\Resources\UserResource;
use App\Models\Like;
use App\Repositories\StatusRepository;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use OpenApi\Spec as OA;

#[OA\Schema(
    schema: 'LikeResponse',
    title: 'LikeResponse',
    required: ['count'],
    properties: [
        new OA\Property(property: 'count', schema: new OA\Schema(description: 'Amount of likes', type: 'integer', format: 'int32', example: 12)),
    ],
)]
class LikesController extends Controller
{
    /**
     * @todo maybe put this in separate controller?
     */
    #[OA\Operation\Get(
        path: '/v1/status/{uuid}/likes',
        operationId: 'getLikesForStatus',
        description: 'Returns array of users that liked the status. Can return an empty dataset when the status author or the requesting user has deactivated likes',
        summary: '[Auth optional] Get likes for status',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-statuses']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Likes'],
        parameters: [
            new OA\Parameter(
                name: 'uuid',
                description: 'UUID of the status. The legacy ID is still accepted.',
                in: 'path',
                required: true,
                schema: new OA\Schema(oneOf: [new OA\Schema(type: 'string', format: 'uuid'), new OA\Schema(type: 'integer')]),
                example: '00000000-0000-0000-0000-000000000000',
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
                            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/UserResource')),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 404, description: 'No status found for this id'),
            new OA\Response(response: 403, description: 'User not authorized to access this status'),
        ],
    )]
    public function show(string $statusId, StatusRepository $statusRepository): AnonymousResourceCollection
    {
        $status = $statusRepository->getByIdOrUuid($statusId)->load('likes.user');

        if (!Gate::allows('like', $status)) {
            // Return empty array if current user or status owner disabled likes
            return UserResource::collection([]);
        }

        return UserResource::collection($status->likes->pluck('user'));
    }

    #[OA\Operation\Post(
        path: '/v1/status/{uuid}/like',
        operationId: 'addLikeToStatus',
        description: 'Add like to status',
        summary: 'Add like to status',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['write-likes']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Likes'],
        parameters: [
            new OA\Parameter(
                name: 'uuid',
                description: 'UUID of the status. The legacy ID is still accepted.',
                in: 'path',
                required: true,
                schema: new OA\Schema(oneOf: [new OA\Schema(type: 'string', format: 'uuid'), new OA\Schema(type: 'integer')]),
                example: '00000000-0000-0000-0000-000000000000',
            ),
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(ref: '#/components/schemas/LikeResponse', type: 'object'),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 403, description: 'User not authorized to access this status'),
            new OA\Response(response: 404, description: 'No status found for this id'),
            new OA\Response(response: 409, description: 'Status already liked by user'),
            new OA\Response(response: 429, description: 'Rate limit exceeded'),
        ],
    )]
    public function create(string $statusId, StatusRepository $statusRepository): JsonResponse
    {
        try {
            $this->authorize('create', Like::class);
            $status = $statusRepository->getByIdOrUuid($statusId);
            StatusBackend::createLike(Auth::user(), $status);

            return $this->sendResponse(
                data: ['count' => $status->likes->count()],
                code: 201,
            );
        } catch (StatusAlreadyLikedException) {
            return $this->sendError(
                error: __('controller.status.like-already'),
                code: 409,
            );
        } catch (AuthorizationException) {
            return $this->sendError(code: 403);
        } catch (ModelNotFoundException) {
            return $this->sendError(code: 404);
        } catch (RateLimitExceededException $exception) {
            return response()->json(null, 429, [
                'X-RateLimit-Limit' => $exception->limit,
                'X-RateLimit-Remaining' => $exception->remaining,
                'X-RateLimit-Reset' => $exception->reset,
            ]);
        }
    }

    #[OA\Operation\Delete(
        path: '/v1/status/{uuid}/like',
        operationId: 'removeLikeFromStatus',
        description: 'Removes like from status',
        summary: 'Remove like from status',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['write-likes']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Likes'],
        parameters: [
            new OA\Parameter(
                name: 'uuid',
                description: 'UUID of the status. The legacy ID is still accepted.',
                in: 'path',
                required: true,
                schema: new OA\Schema(oneOf: [new OA\Schema(type: 'string', format: 'uuid'), new OA\Schema(type: 'integer')]),
                example: '00000000-0000-0000-0000-000000000000',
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
                            schema: new OA\Schema(ref: '#/components/schemas/LikeResponse', type: 'object'),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 400, description: 'Bad request'),
            new OA\Response(response: 404, description: 'No status found for this id'),
        ],
    )]
    public function destroy(string $statusId, StatusRepository $statusRepository): JsonResponse
    {
        try {
            $status = $statusRepository->getByIdOrUuid($statusId);
            StatusBackend::destroyLike(Auth::user(), $status->id);
            $status->refresh();

            return $this->sendResponse(
                data: ['count' => $status->likes->count()],
            );
        } catch (InvalidArgumentException|ModelNotFoundException) {
            return $this->sendError('No status found for this id');
        }
    }
}
