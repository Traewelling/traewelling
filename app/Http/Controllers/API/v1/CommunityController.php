<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\v1;

use App\Http\Resources\Contribution\CommunityProfileResource;
use App\Http\Resources\Contribution\ContributionHistoryResource;
use App\Models\ContributionHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Spec as OA;

#[OA\Tag(name: 'Community', description: 'Community contribution system endpoints')]
class CommunityController extends Controller
{
    #[OA\Operation\Get(
        path: '/v1/community/profile',
        operationId: 'getCommunityProfile',
        description: 'Returns contribution XP, level, and progress information for the authenticated user',
        summary: 'Get your contribution profile',
        security: [new OA\Security\Requirement(scheme: 'passport')],
        tags: ['Community'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(ref: '#/components/schemas/CommunityProfile'),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ],
    )]
    public function getMyProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->sendResponse(new CommunityProfileResource($user));
    }

    #[OA\Operation\Get(
        path: '/v1/community/history',
        operationId: 'getCommunityHistory',
        description: 'Returns a cursor-paginated list of contribution history entries for the authenticated user',
        summary: 'Get your contribution history',
        security: [new OA\Security\Requirement(scheme: 'passport')],
        tags: ['Community'],
        parameters: [
            new OA\Parameter(
                name: 'cursor',
                description: 'Cursor for pagination',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string'),
            ),
            new OA\Parameter(
                name: 'limit',
                description: 'Number of entries per page (min 5, max 50, default 15)',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 15, maximum: 50, minimum: 5),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/ContributionHistory')),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ],
    )]
    public function getHistory(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'limit' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $limit = (int) ($validated['limit'] ?? 15);

        $history = ContributionHistory::where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->cursorPaginate($limit);

        return ContributionHistoryResource::collection($history);
    }
}
