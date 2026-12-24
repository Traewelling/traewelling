<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Dto\Internal\CheckinSuccessDto;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    schema: 'PointsCalculation',
    title: 'PointsCalculation',
    required: ['base', 'distance', 'factor', 'reason'],
    properties: [
        new OA\Property(property: 'base', schema: new OA\Schema(description: 'Basepoints for this type of vehicle', type: 'number', format: 'float', example: 0.5)),
        new OA\Property(property: 'distance', schema: new OA\Schema(description: 'Points for the travelled distance', type: 'number', format: 'float', example: 0.25)),
        new OA\Property(property: 'factor', schema: new OA\Schema(type: 'number', format: 'float', example: 0.25)),
        new OA\Property(property: 'reason', schema: new OA\Schema(ref: '#/components/schemas/PointReason', example: 1)),
    ],
)]
#[OA\Schema(
    schema: 'Points',
    title: 'Points',
    description: 'Points model',
    required: ['points', 'calculation'],
    properties: [
        new OA\Property(property: 'points', schema: new OA\Schema(description: 'points', type: 'integer', example: 1)),
        new OA\Property(property: 'calculation', schema: new OA\Schema(ref: '#/components/schemas/PointsCalculation')),
    ],
)]
#[OA\Schema(
    title: 'CheckinResponse',
    required: ['status', 'points', 'alsoOnThisConnection'],
    properties: [
        new OA\Property(property: 'status', schema: new OA\Schema(ref: '#/components/schemas/StatusResource')),
        new OA\Property(property: 'points', schema: new OA\Schema(ref: '#/components/schemas/Points')),
        new OA\Property(
            property: 'alsoOnThisConnection',
            schema: new OA\Schema(description: 'Statuses of other people on this connection', type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/StatusResource')),
        ),
    ],
)]
class CheckinSuccessResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var CheckinSuccessDto $this */
        return [
            'status' => new StatusResource($this->status),
            'points' => [
                'points' => $this->pointCalculation->points,
                'calculation' => [
                    'base' => $this->pointCalculation->base,
                    'distance' => $this->pointCalculation->distance,
                    'factor' => $this->pointCalculation->factor,
                    'reason' => $this->pointCalculation->reason->value,
                ],
            ],
            'alsoOnThisConnection' => StatusResource::collection($this->alsoOnThisConnection),
        ];
    }
}
