<?php

namespace App\Http\Resources;

use App\Dto\Internal\GlobalCheckinStats;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'StatisticsGlobalData',
    required: ['distance', 'duration', 'activeUsers'],
    properties: [
        new OA\Property(
            property: 'distance',
            schema: new OA\Schema(description: 'Globally travelled distance in meters', type: 'integer', example: 1000),
        ),
        new OA\Property(
            property: 'duration',
            schema: new OA\Schema(description: 'Globally travelled duration in minutes', type: 'integer', example: 1000),
        ),
        new OA\Property(
            property: 'activeUsers',
            schema: new OA\Schema(description: 'Number of active users', type: 'integer', example: 1000),
        ),
    ],
)]
class StatisticsGlobalData extends JsonResource
{
    public function toArray($request): array
    {
        /** @var GlobalCheckinStats $this */
        return [
            'distance' => $this->distance,
            'duration' => $this->duration,
            'activeUsers' => $this->userCount,
        ];
    }
}
