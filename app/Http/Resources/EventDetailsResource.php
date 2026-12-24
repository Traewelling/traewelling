<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'EventDetails',
    required: ['id', 'uuid', 'slug', 'totalDistance', 'totalDuration'],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 39)),
        new OA\Property(property: 'uuid', schema: new OA\Schema(type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000')),
        new OA\Property(property: 'slug', schema: new OA\Schema(type: 'string', example: '9_euro_ticket')),
        new OA\Property(property: 'totalDistance', schema: new OA\Schema(description: 'distance travelled in meters', type: 'integer', example: 12345)),
        new OA\Property(property: 'totalDuration', schema: new OA\Schema(description: 'duration travelled in minutes', type: 'integer', example: 12345)),
    ],
)]
class EventDetailsResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'slug' => $this->slug,
            'totalDistance' => $this->totalDistance,
            'totalDuration' => $this->totalDuration,
        ];
    }
}
