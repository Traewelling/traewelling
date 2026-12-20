<?php

declare(strict_types=1);

namespace App\Http\Resources\v2;

use App\Enum\Business;
use App\Enum\StatusVisibility;
use App\Http\Resources\ClientResource;
use App\Http\Resources\StatusTagResource;
use App\Http\Resources\TicketResource;
use App\Models\Mention;
use App\Models\Status;
use App\Models\StatusTag;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'StatusResourceV2',
    required: [
        'id',
        'body',
        'business',
        'visibility',
        'likes',
        'trip',
        'origin',
        'destination',
        'distance',
        'duration',
        'points',
        'manualDeparture',
        'manualArrival',
        'client',
        'event',
        'user',
        'createdBy',
        'tags',
        'ticket',
        'moderation',
        'createdAt',
    ],
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000'),
        new OA\Property(
            property: 'body',
            description: 'Null if the text is empty or hidden by the moderation team.',
            required: ['text', 'mentions'],
            properties: [
                new OA\Property(property: 'text', description: 'User defined status text', type: 'string', example: 'Hello @Gertrud123!'),
                new OA\Property(property: 'mentions', type: 'array', items: new OA\Items(ref: MentionResource::class)),
            ],
            type: 'object',
            nullable: true,
        ),
        new OA\Property(property: 'business', ref: Business::class),
        new OA\Property(property: 'visibility', ref: StatusVisibility::class),
        new OA\Property(
            property: 'likes',
            required: ['count', 'liked', 'likable'],
            properties: [
                new OA\Property(property: 'count', description: 'How many people have liked this status', type: 'integer', example: 12),
                new OA\Property(property: 'liked', description: 'Did the currently authenticated user like this status?', type: 'boolean', example: true),
                new OA\Property(property: 'likable', description: 'Do the author of this status and the currently authenticated user allow liking of statuses? Only show the like UI if set to true', type: 'boolean', example: true),
            ],
            type: 'object',
        ),
        new OA\Property(property: 'trip', ref: TripResource::class),
        new OA\Property(property: 'origin', ref: StopoverResource::class),
        new OA\Property(property: 'destination', ref: StopoverResource::class),
        new OA\Property(property: 'distance', description: 'Distance in meters', type: 'integer', example: 10000),
        new OA\Property(property: 'duration', description: 'Duration in minutes', type: 'integer', example: 30),
        new OA\Property(property: 'points', type: 'integer', example: 37),
        new OA\Property(property: 'manualDeparture', type: 'string', format: 'date-time', example: '2022-07-17T13:37:00+02:00', nullable: true),
        new OA\Property(property: 'manualArrival', type: 'string', format: 'date-time', example: '2022-07-17T13:37:00+02:00', nullable: true),
        new OA\Property(property: 'client', ref: ClientResource::class, nullable: true),
        new OA\Property(property: 'event', ref: EventResource::class, nullable: true),
        new OA\Property(property: 'user', ref: LightUserResource::class),
        new OA\Property(property: 'createdBy', ref: LightUserResource::class, nullable: true),
        new OA\Property(property: 'tags', type: 'array', items: new OA\Items(ref: StatusTagResource::class)),
        new OA\Property(property: 'ticket', ref: TicketResource::class, nullable: true),
        new OA\Property(
            property: 'moderation',
            description: 'Moderation of this status. Only set for the status owner.',
            required: ['notes', 'lockVisibility', 'hideBody'],
            properties: [
                new OA\Property(property: 'notes', description: 'A note left by the moderation team, e.g. a warning or hint explaining why this status was moderated.', type: 'string', nullable: true),
                new OA\Property(property: 'lockVisibility', description: 'Whether the visibility is locked by an admin and cannot be changed by the owner.', type: 'boolean'),
                new OA\Property(property: 'hideBody', description: 'Whether the status body is hidden from other users by an admin.', type: 'boolean'),
            ],
            type: 'object',
            nullable: true,
        ),
        new OA\Property(property: 'createdAt', description: 'creation date of this status', type: 'string', format: 'date-time', example: '2022-07-17T13:37:00+02:00'),
    ],
)]
class StatusResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Status $this */
        $isOwner = auth()->id() === $this->user_id;
        $checkin = $this->checkin;
        $canViewBody = Gate::allows('viewBody', $this->resource);

        return [
            'id' => $this->uuid,
            'body' => $canViewBody && filled($this->body) ? [
                'text' => $this->body,
                'mentions' => $this->mentions
                    ->sortBy('position')
                    ->map(fn (Mention $mention) => new MentionResource($mention, $this->body))
                    ->values(),
            ] : null,
            'business' => (int) $this->business->value,
            'visibility' => (int) $this->visibility->value,
            'likes' => [
                'count' => (int) ($this->likes_count ?? $this->likes()->count()),
                'liked' => auth()->check() && $this->likes()->where('user_id', auth()->id())->exists(),
                'likable' => Gate::allows('like', $this->resource),
            ],
            'trip' => new TripResource($checkin->trip),
            'origin' => new StopoverResource($checkin->originStopover),
            'destination' => new StopoverResource($checkin->destinationStopover),
            'distance' => (int) $checkin->distance,
            'duration' => (int) $checkin->duration,
            'points' => ($request->user()?->points_enabled ?? true) ? (int) $checkin->points : 0,
            'manualDeparture' => $checkin->manual_departure?->toIso8601String(),
            'manualArrival' => $checkin->manual_arrival?->toIso8601String(),
            'client' => new ClientResource($this->client),
            'event' => $this->event ? new EventResource($this->event) : null,
            'user' => new LightUserResource($this->user),
            'createdBy' => $this->createdByUser ? new LightUserResource($this->createdByUser) : null,
            'tags' => StatusTagResource::collection($this->tags->filter(fn (StatusTag $tag) => Gate::allows('view', $tag))),
            'ticket' => $isOwner && $this->ticket !== null ? new TicketResource($this->ticket) : null,
            'moderation' => $isOwner ? [
                'notes' => $this->moderation_notes,
                'lockVisibility' => (bool) $this->lock_visibility,
                'hideBody' => (bool) $this->hide_body,
            ] : null,
            'createdAt' => $this->created_at->toIso8601String(),
        ];
    }
}
