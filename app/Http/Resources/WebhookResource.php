<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'WebhookResource',
    description: 'Webhook model',
    required: ['id', 'client', 'user', 'url', 'createdAt', 'events', 'disabledAt'],
    properties: [
        new OA\Property(
            property: 'id',
            schema: new OA\Schema(description: 'ID', format: 'int', example: 12345)
        ),
        new OA\Property(property: 'client', schema: new OA\Schema(ref: '#/components/schemas/ClientResource')),
        new OA\Property(property: 'user', schema: new OA\Schema(ref: '#/components/schemas/LightUserResource')),
        new OA\Property(
            property: 'url',
            schema: new OA\Schema(description: 'URL where the webhook gets sent to', example: 'https://example.com/webhook')
        ),
        new OA\Property(
            property: 'createdAt',
            schema: new OA\Schema(description: 'The ISO 8601 timestamp when the webhook was created', type: 'string', format: 'date-time', example: '2024-01-01T12:00:00Z')
        ),
        new OA\Property(
            property: 'events',
            schema: new OA\Schema(description: 'List of events which are triggered for this webhook', type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/WebhookEventResource'))
        ),
        new OA\Property(
            property: 'disabledAt',
            schema: new OA\Schema(description: 'ISO 8601 timestamp when the webhook was automatically disabled due to repeated failures, or null if active', type: 'string', format: 'date-time', example: '2026-04-08T10:00:00Z', nullable: true)
        ),
    ],
    type: 'object'
)]
class WebhookResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'client' => new ClientResource($this->client),
            'user' => new LightUserResource($this->user),
            'url' => $this->url,
            'createdAt' => $this->created_at->toIso8601String(),
            'events' => WebhookEventResource::collection($this->events),
            'disabledAt' => $this->disabled_at?->toIso8601String(),
        ];
    }
}
