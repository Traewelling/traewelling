<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\v1;

use App\Http\Resources\MotisSourceLicenseResource;
use App\Models\MotisSourceLicense;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Spec as OA;

class MotisSourceController extends Controller
{
    #[OA\Operation\Get(
        path: '/v1/motis-sources',
        operationId: 'getMotisSources',
        description: 'Returns the transit data sources used by this instance, with their license information.',
        summary: 'List transit data sources',
        tags: ['Debug'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of transit data sources',
                content: new OA\MediaType\Json(
                    required: ['data'],
                    properties: [
                        new OA\Property(property: 'data', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: MotisSourceLicenseResource::class))),
                    ],
                ),
            ),
        ],
    )]
    public function index(): AnonymousResourceCollection
    {
        $sources = MotisSourceLicense::with('manualLicense')
            ->orderBy('country')
            ->get();

        return MotisSourceLicenseResource::collection($sources);
    }
}
