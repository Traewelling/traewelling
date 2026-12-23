<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\v2;

use App\Http\Controllers\Controller;
use App\Http\Resources\CursorPaginationMetaResource;
use App\Http\Resources\LinksResource;
use App\Http\Resources\UserNotificationResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use OpenApi\Spec as OA;

class NotificationsController extends Controller
{
    #[OA\Operation\Get(
        path: '/v2/notifications',
        operationId: 'listNotificationsV2',
        summary: 'Get cursor paginated notifications for authenticated user',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['read-notifications']), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Notifications'],
        parameters: [
            new OA\Parameter(name: 'cursor', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data', 'links', 'meta'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: UserNotificationResource::class)),
                        ),
                        new OA\Property(property: 'links', schema: new OA\Schema(ref: LinksResource::class)),
                        new OA\Property(property: 'meta', schema: new OA\Schema(ref: CursorPaginationMetaResource::class)),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ],
    )]
    public function index(): AnonymousResourceCollection
    {
        return UserNotificationResource::collection(
            Auth::user()->notifications()->orderByDesc('id')->cursorPaginate(15)
        );
    }
}
