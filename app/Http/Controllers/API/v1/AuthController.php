<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Resources\UserAuthResource;
use App\Services\OAuth\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Spec as OA;

class AuthController extends Controller
{
    /**
     * @api v1
     */
    #[OA\Operation\Post(
        path: '/v1/auth/logout',
        operationId: 'logoutUser',
        summary: 'Logout & invalidate current bearer token',
        security: [new OA\Security\Requirement(scheme: 'passport'), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Auth'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['status'],
                    properties: [new OA\Property(property: 'status', schema: new OA\Schema(example: 'success'))],
                ),
            ),
            new OA\Response(response: 500, description: 'Error during revoke'),
        ],
    )]
    public function logout(Request $request, TokenService $tokenService): JsonResponse
    {
        $token = $tokenService->resolveCurrentToken($request->user());
        if ($token === null) {
            return $this->sendResponse('unknown', 500);
        }

        $tokenService->revokeToken($token);

        return $this->sendResponse();
    }

    /**
     * @api v1
     */
    #[OA\Operation\Get(
        path: '/v1/auth/user',
        operationId: 'getAuthenticatedUser',
        description: 'Get all profile information about the authenticated user',
        summary: 'Get authenticated user information',
        security: [new OA\Security\Requirement(scheme: 'passport'), new OA\Security\Requirement(scheme: 'token')],
        tags: ['Auth', 'User'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(ref: '#/components/schemas/UserAuthResource', type: 'object'),
                        ),
                    ],
                ),
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ],
    )]
    public function user(Request $request): UserAuthResource
    {
        $request->user()->loadMissing(['home', 'roles']);

        return new UserAuthResource($request->user());
    }
}
