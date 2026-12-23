<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enum\TripSource;
use App\Models\Event;
use App\Models\Report;
use App\Models\Status;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    schema: 'ReportResource',
    required: ['id', 'status', 'subject_type', 'subject_id', 'subject', 'other_unresolved_reports', 'reason', 'description', 'reporter', 'created_at', 'activities'],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'string', format: 'uuid', example: '123e4567-e89b-12d3-a456-426614174000')),
        new OA\Property(property: 'status', schema: new OA\Schema(type: 'string', example: 'open', enum: ['open', 'waiting', 'closed'])),
        new OA\Property(property: 'subject_type', schema: new OA\Schema(type: 'string', example: 'Status')),
        new OA\Property(property: 'subject_id', schema: new OA\Schema(type: 'integer', example: 1)),
        new OA\Property(
            property: 'subject',
            schema: new OA\Schema(description: 'Null if the subject no longer exists', required: ['uuid', 'user', 'body', 'name', 'line_name', 'origin', 'destination', 'manual_trip'], properties: [
                new OA\Property(property: 'uuid', schema: new OA\Schema(type: 'string', format: 'uuid', nullable: true)),
                new OA\Property(property: 'user', schema: new OA\Schema(ref: LightUserResource::class, nullable: true)),
                new OA\Property(property: 'body', schema: new OA\Schema(type: 'string', nullable: true)),
                new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', nullable: true)),
                new OA\Property(property: 'line_name', schema: new OA\Schema(type: 'string', nullable: true)),
                new OA\Property(property: 'origin', schema: new OA\Schema(type: 'string', nullable: true)),
                new OA\Property(property: 'destination', schema: new OA\Schema(type: 'string', nullable: true)),
                new OA\Property(property: 'manual_trip', schema: new OA\Schema(type: 'boolean', nullable: true)),
            ], type: 'object', nullable: true),
        ),
        new OA\Property(property: 'other_unresolved_reports', schema: new OA\Schema(description: 'Other open or waiting reports on the same subject', type: 'integer')),
        new OA\Property(property: 'reason', schema: new OA\Schema(type: 'string', nullable: true, enum: ['inappropriate', 'implausible', 'spam', 'illegal', 'other'])),
        new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'reporter', schema: new OA\Schema(ref: '#/components/schemas/LightUserResource', nullable: true)),
        new OA\Property(property: 'created_at', schema: new OA\Schema(type: 'string', format: 'date-time')),
        new OA\Property(
            property: 'activities',
            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(
                properties: [
                    new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
                    new OA\Property(property: 'description', schema: new OA\Schema(type: 'string')),
                    new OA\Property(property: 'causer', schema: new OA\Schema(ref: '#/components/schemas/LightUserResource', nullable: true)),
                    new OA\Property(property: 'properties', schema: new OA\Schema(type: 'object', nullable: true)),
                    new OA\Property(property: 'created_at', schema: new OA\Schema(type: 'string', format: 'date-time')),
                ],
            ), nullable: true),
        ),
    ],
)]
class ReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Report $this */
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'subject_type' => class_basename($this->subject_type),
            'subject_id' => $this->subject_id,
            'subject' => $this->whenLoaded('subject', fn () => $this->subjectSummary()),
            'other_unresolved_reports' => $this->whenHas('other_unresolved_reports', fn () => (int) $this->other_unresolved_reports),
            'reason' => $this->reason?->value,
            'description' => $this->description,
            'reporter' => new LightUserResource($this->whenLoaded('reporter')),
            'created_at' => $this->created_at,
            'activities' => $this->whenLoaded('activitiesAsSubject', fn () => $this->activitiesAsSubject->map(fn ($activity) => [
                'id' => $activity->id,
                'description' => $activity->description,
                'causer' => $activity->causer ? new LightUserResource($activity->causer) : null,
                'properties' => $activity->properties,
                'created_at' => $activity->created_at,
            ])),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function subjectSummary(): ?array
    {
        $subject = $this->subject;
        if ($subject === null) {
            return null;
        }

        $checkin = $subject instanceof Status ? $subject->checkin : null;
        $trip = $subject instanceof Trip ? $subject : $checkin?->trip;
        $user = match (true) {
            $subject instanceof User => $subject,
            $subject instanceof Status, $subject instanceof Trip => $subject->user,
            default => null,
        };

        return [
            'uuid' => $subject instanceof Status || $subject instanceof Event ? $subject->uuid : null,
            'user' => $user !== null ? new LightUserResource($user) : null,
            'body' => $subject instanceof Status ? $subject->body : null,
            'name' => $subject instanceof Event ? $subject->name : null,
            'line_name' => $trip?->linename,
            'origin' => $checkin?->originStopover?->station?->name ?? ($subject instanceof Trip ? $subject->originStation?->name : null),
            'destination' => $checkin?->destinationStopover?->station?->name ?? ($subject instanceof Trip ? $subject->destinationStation?->name : null),
            'manual_trip' => $trip !== null ? $trip->source === TripSource::USER : null,
        ];
    }
}
