<?php

namespace App\Http\Resources;

use App\Dto\MentionDto;
use App\Models\Status;
use App\Models\StatusTag;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use OpenApi\Spec as OA;

/**
 * @deprecated use v2\StatusResource instead
 */
#[OA\Schema(
    title: 'Status',
    required: [
        'id',
        'uuid',
        'body',
        'business',
        'bodyMentions',
        'business',
        'visibility',
        'likes',
        'liked',
        'isLikable',
        'client',
        'createdAt',
        'event',
        'tags',
        'checkin',
        'user',
        'createdBy',
        'ticket',
        'moderation_notes',
        'lock_visibility',
        'hide_body',
    ],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 12345)),
        new OA\Property(property: 'uuid', schema: new OA\Schema(type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000')),
        new OA\Property(
            property: 'body',
            schema: new OA\Schema(description: 'User defined status text', example: 'Hello world!'),
        ),
        new OA\Property(
            property: 'bodyMentions',
            schema: new OA\Schema(description: 'Mentions in the status body', type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/MentionDto')),
        ),
        new OA\Property(property: 'business', schema: new OA\Schema(ref: '#/components/schemas/Business')),
        new OA\Property(property: 'visibility', schema: new OA\Schema(ref: '#/components/schemas/StatusVisibility')),
        new OA\Property(
            property: 'likes',
            schema: new OA\Schema(description: 'How many people have liked this status', type: 'integer', example: 12),
        ),
        new OA\Property(
            property: 'liked',
            schema: new OA\Schema(description: 'Did the currently authenticated user like this status? (if unauthenticated = false)', type: 'boolean', example: true),
        ),
        new OA\Property(
            property: 'isLikable',
            schema: new OA\Schema(description: 'Do the author of this status and the currently authenticated user allow liking of statuses? Only show the like UI if set to true', type: 'boolean', example: true),
        ),
        new OA\Property(property: 'client', schema: new OA\Schema(ref: '#/components/schemas/ClientResource', nullable: true)),
        new OA\Property(property: 'checkin', schema: new OA\Schema(ref: '#/components/schemas/TransportResource')),
        new OA\Property(
            property: 'event',
            schema: new OA\Schema(ref: '#/components/schemas/EventResource', nullable: true),
        ),
        new OA\Property(property: 'user', schema: new OA\Schema(ref: '#/components/schemas/LightUserResource')),
        new OA\Property(
            property: 'createdBy',
            schema: new OA\Schema(ref: '#/components/schemas/LightUserResource', description: 'User who created this check-in on behalf of the status owner (null if self-checkin)', nullable: true),
        ),
        new OA\Property(
            property: 'tags',
            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/StatusTagResource')),
        ),
        new OA\Property(
            property: 'ticket',
            schema: new OA\Schema(ref: '#/components/schemas/TicketResource', description: 'The ticket assigned to this status. Only present for the status owner.', nullable: true),
        ),
        new OA\Property(
            property: 'moderation_notes',
            schema: new OA\Schema(description: 'A note left by the moderation team, e.g. a warning or hint explaining why this status was moderated. Only present for the status owner.', type: 'string', nullable: true),
        ),
        new OA\Property(
            property: 'lock_visibility',
            schema: new OA\Schema(description: 'Whether the visibility is locked by an admin and cannot be changed by the owner. Only present for the status owner.', type: 'boolean', nullable: true),
        ),
        new OA\Property(
            property: 'hide_body',
            schema: new OA\Schema(description: 'Whether the status body is hidden from other users by an admin. Only present for the status owner.', type: 'boolean', nullable: true),
        ),
        new OA\Property(
            property: 'createdAt',
            schema: new OA\Schema(description: 'creation date of this status', type: 'string', format: 'datetime', example: '2022-07-17T13:37:00+02:00'),
        ),
    ],
    deprecated: false,
)]
class StatusResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Status $this */
        $canViewBody = Gate::allows('viewBody', $this->resource);

        return [
            'id' => (int) $this->id,
            'uuid' => $this->uuid,
            'body' => $canViewBody ? (string) $this->body : '',
            'bodyMentions' => $canViewBody ? $this->mentions->map(
                fn ($mention) => new MentionDto($mention->mentioned, $mention->position, $mention->length)
            ) : [],
            'business' => (int) $this->business->value,
            'visibility' => (int) $this->visibility->value,
            'likes' => (int) $this->likes->count(),
            'liked' => (bool) $this->favorited,
            'isLikable' => Gate::allows('like', $this->resource),
            'checkin' => new TransportResource($this->checkin),
            'client' => new ClientResource($this->client),
            'event' => new EventResource($this?->event),
            'user' => new LightUserResource($this->user),
            'createdBy' => $this->createdByUser ? new LightUserResource($this->createdByUser) : null,
            'tags' => StatusTagResource::collection($this->tags->filter(fn (StatusTag $tag) => Gate::allows('view', $tag))),
            'ticket' => $this->when(
                auth()->id() === $this->user_id && $this->ticket !== null,
                fn () => new TicketResource($this->ticket),
                null,
            ),
            'moderation_notes' => $this->when(
                auth()->id() === $this->user_id,
                fn () => $this->moderation_notes,
            ),
            'lock_visibility' => $this->when(
                auth()->id() === $this->user_id,
                fn () => (bool) $this->lock_visibility,
            ),
            'hide_body' => $this->when(
                auth()->id() === $this->user_id,
                fn () => (bool) $this->hide_body,
            ),
            'createdAt' => $this->created_at->toIso8601String(),

        ];
    }
}
