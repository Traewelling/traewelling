<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Resources\TokenResource;
use App\Services\OAuth\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Laravel\Passport\Token;
use OpenApi\Spec as OA;

class TokenController extends Controller
{
    public function __construct(private readonly TokenService $tokenService)
    {
        parent::__construct();
    }

    #[OA\Operation\Get(
        path: '/v1/security/tokens',
        operationId: 'getTokens',
        description: 'Get all active API tokens for the authenticated user',
        summary: 'Get active API tokens',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['scope:extra-terminate-sessions'])],
        tags: ['Security'],
        responses: [
            new OA\Response(
                response: 200,
                description: Controller::OA_DESC_SUCCESS,
                content: new OA\MediaType\Json(
                    type: 'object',
                    required: ['data'],
                    properties: [
                        new OA\Property(property: 'data', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/TokenResource'))),
                    ]
                ),
            ),
        ]
    )]
    public function index(): AnonymousResourceCollection
    {
        return TokenResource::collection($this->tokenService->getActiveTokens(auth()->user()));
    }

    #[OA\Operation\Post(
        path: '/v1/security/tokens',
        operationId: 'createToken',
        description: 'Create a new API token for the authenticated user. Requires a personal access token, third-party OAuth application tokens are not accepted.',
        summary: 'Create API token',
        security: [new OA\Security\Requirement(scheme: 'token')],
        tags: ['Security'],
        responses: [
            new OA\Response(
                response: 201,
                description: Controller::OA_DESC_SUCCESS,
                content: new OA\MediaType\Json(
                    type: 'object',
                    required: ['data'],
                    properties: [
                        new OA\Property(property: 'data', schema: new OA\Schema(type: 'object', required: ['token'], properties: [
                            new OA\Property(property: 'token', schema: new OA\Schema(description: 'The newly created API token', type: 'string', example: 'abc123def456')),
                        ])),
                    ]
                ),
            ),
        ]
    )]
    public function createToken(Request $request): JsonResponse
    {
        $token = $this->tokenService->createPersonalAccessToken(auth()->user());

        return $this->sendResponse(['token' => $token], 201);
    }

    #[OA\Operation\Delete(
        path: '/v1/security/tokens/{tokenId}',
        operationId: 'revokeToken',
        description: 'Revoke a specific API token for the authenticated user',
        summary: 'Revoke API token',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['scope:extra-terminate-sessions'])],
        tags: ['Security'],
        parameters: [
            new OA\Parameter(
                name: 'tokenId',
                in: 'path',
                description: 'The ID of the token to revoke',
                required: true,
                schema: new OA\Schema(type: 'string'),
            ),
        ],
        responses: [
            new OA\Response(response: 204, description: Controller::OA_DESC_NO_CONTENT),
            new OA\Response(response: 403, description: Controller::OA_DESC_FORBIDDEN),
            new OA\Response(response: 404, description: Controller::OA_DESC_NOT_FOUND),
        ]
    )]
    public function revokeToken(Request $request, string $tokenId): JsonResponse
    {
        $token = Token::findOrFail($tokenId);

        if (Gate::forUser(auth()->user())->denies('delete', $token)) {
            return $this->sendError(null, 403);
        }

        $this->tokenService->revokeTokenAndClientWebhooks($token);

        return $this->sendResponse(null, 204);
    }

    #[OA\Operation\Delete(
        path: '/v1/security/tokens',
        operationId: 'revokeAllTokens',
        description: 'Revoke all API tokens for the authenticated user',
        summary: 'Revoke all API tokens',
        security: [new OA\Security\Requirement(scheme: 'passport', scopes: ['scope:extra-terminate-sessions'])],
        tags: ['Security'],
        responses: [new OA\Response(response: 204, description: Controller::OA_DESC_NO_CONTENT)]
    )]
    public function revokeAllTokens(): JsonResponse
    {
        $this->tokenService->revokeAllTokens(auth()->user());

        return $this->sendResponse(null, 204);
    }
}
