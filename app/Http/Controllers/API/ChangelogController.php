<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChangelogResource;
use App\Services\ChangelogService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Spec as OA;

class ChangelogController extends Controller
{
    private ChangelogService $backendController;

    public function __construct(ChangelogService $backendController)
    {
        $this->backendController = $backendController;
    }

    #[OA\Operation\Get(
        path: '/v1/app/changelog',
        operationId: 'getChangelog',
        responses: [
            new OA\Response(
                response: 200,
                description: 'Successful operation',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(
                            property: 'data',
                            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: ChangelogResource::class))
                        ),
                    ]
                )
            ),
        ]
    )]
    public function getChangelog(): AnonymousResourceCollection
    {
        return ChangelogResource::collection($this->backendController->getChangelog());
    }
}
