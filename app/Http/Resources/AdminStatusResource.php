<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Status;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'AdminStatusResource',
    required: ['id', 'uuid', 'body', 'visibility', 'business', 'moderationNotes', 'lockVisibility', 'hideBody', 'eventId', 'user', 'checkin', 'stopovers', 'createdAt', 'updatedAt', 'client', 'createdBy'],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 12345)),
        new OA\Property(property: 'uuid', schema: new OA\Schema(type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000')),
        new OA\Property(property: 'body', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'visibility', schema: new OA\Schema(type: 'integer', example: 0)),
        new OA\Property(property: 'business', schema: new OA\Schema(type: 'integer', example: 0)),
        new OA\Property(property: 'moderationNotes', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'lockVisibility', schema: new OA\Schema(type: 'boolean')),
        new OA\Property(property: 'hideBody', schema: new OA\Schema(type: 'boolean')),
        new OA\Property(property: 'eventId', schema: new OA\Schema(type: 'integer', nullable: true)),
        new OA\Property(property: 'user', schema: new OA\Schema(ref: LightUserResource::class)),
        new OA\Property(property: 'checkin', schema: new OA\Schema(ref: TransportResource::class, nullable: true)),
        new OA\Property(
            property: 'stopovers',
            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: StopoverResource::class)),
        ),
        new OA\Property(property: 'createdAt', schema: new OA\Schema(type: 'string', format: 'date-time')),
        new OA\Property(property: 'updatedAt', schema: new OA\Schema(type: 'string', format: 'date-time')),
        new OA\Property(
            property: 'client',
            schema: new OA\Schema(ref: ClientResource::class, nullable: true),
        ),
        new OA\Property(property: 'createdBy', schema: new OA\Schema(ref: LightUserResource::class, nullable: true)),
    ],
)]
class AdminStatusResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Status $this */
        return [
            'id' => (int) $this->id,
            'uuid' => $this->uuid,
            'body' => $this->body,
            'visibility' => (int) $this->visibility->value,
            'business' => (int) $this->business->value,
            'moderationNotes' => $this->moderation_notes,
            'lockVisibility' => (bool) $this->lock_visibility,
            'hideBody' => (bool) $this->hide_body,
            'eventId' => $this->event_id,
            'user' => new LightUserResource($this->user),
            'checkin' => $this->checkin ? new TransportResource($this->checkin) : null,
            'stopovers' => $this->checkin?->trip ? StopoverResource::collection($this->checkin->trip->stopovers) : [],
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
            'client' => new ClientResource($this->whenLoaded('client')),
            'createdBy' => new LightUserResource($this->whenLoaded('createdByUser')),
        ];
    }
}
