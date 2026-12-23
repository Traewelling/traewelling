<?php

namespace App\Http\Resources;

use App\Models\Alert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    schema: 'AlertResource',
    required: ['id', 'type', 'active_from', 'active_until', 'url', 'translations'],
    properties: [
        new OA\Property(
            property: 'id',
            schema: new OA\Schema(type: 'string', example: '123e4567-e89b-12d3-a456-426614174000'),
        ),
        new OA\Property(
            property: 'type',
            schema: new OA\Schema(type: 'string', example: 'info', enum: ['info', 'warning', 'danger', 'success']),
        ),
        new OA\Property(
            property: 'active_from',
            schema: new OA\Schema(type: 'string', format: 'date-time', example: '2023-10-01T00:00:00Z'),
        ),
        new OA\Property(
            property: 'active_until',
            schema: new OA\Schema(type: 'string', format: 'date-time', example: '2023-10-31T23:59:59Z', nullable: true),
        ),
        new OA\Property(
            property: 'url',
            schema: new OA\Schema(type: 'string', example: 'https://example.com', nullable: true),
        ),
        new OA\Property(
            property: 'translations',
            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/AlertTranslationResource')),
        ),
    ],
)]
class AlertResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Alert $this */
        return [
            'id' => $this->id,
            'type' => $this->type,
            'active_from' => $this->active_from,
            'active_until' => $this->active_until,
            'url' => $this->url,
            'translations' => AlertTranslationResource::collection($this->translations),
        ];
    }
}
