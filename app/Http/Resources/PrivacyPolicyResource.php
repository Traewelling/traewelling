<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Dto\PrivacyPolicyWithAcceptance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    schema: 'Privacy Policy',
    required: ['id', 'validFrom', 'de', 'en', 'acceptedAt', 'hasOldAcceptance', 'upcoming'],
    properties: [
        new OA\Property(
            property: 'id',
            schema: new OA\Schema(description: 'UUID of the privacy policy', type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000'),
        ),
        new OA\Property(
            property: 'validFrom',
            schema: new OA\Schema(description: 'Date and time from which this privacy policy is valid', type: 'string', format: 'date-time', example: '2022-01-05T16:26:14.000000Z'),
        ),
        new OA\Property(
            property: 'en',
            schema: new OA\Schema(description: 'Privacy policy text in English (Markdown)', type: 'string', example: 'This is the english privacy policy'),
        ),
        new OA\Property(
            property: 'de',
            schema: new OA\Schema(description: 'Privacy policy text in German (Markdown)', type: 'string', example: 'Dies ist die deutsche Datenschutzerklärung'),
        ),
        new OA\Property(
            property: 'acceptedAt',
            schema: new OA\Schema(description: 'When the current user accepted this privacy policy. Null if not yet accepted.', type: 'string', format: 'date-time', example: '2022-01-05T16:26:14.000000Z', nullable: true),
        ),
        new OA\Property(
            property: 'hasOldAcceptance',
            schema: new OA\Schema(description: 'True if the user has accepted a previous (now outdated) version of the privacy policy.', type: 'boolean', example: false),
        ),
        new OA\Property(
            property: 'upcoming',
            schema: new OA\Schema(description: 'Next privacy policy that is not yet in effect, if any.', nullable: true, properties: [
                new OA\Property(property: 'id', schema: new OA\Schema(type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000')),
                new OA\Property(property: 'validFrom', schema: new OA\Schema(type: 'string', format: 'date-time', example: '2022-01-05T16:26:14.000000Z')),
                new OA\Property(property: 'en', schema: new OA\Schema(type: 'string', example: 'This is the english privacy policy')),
                new OA\Property(property: 'de', schema: new OA\Schema(type: 'string', example: 'Dies ist die deutsche Datenschutzerklärung')),
                new OA\Property(property: 'acceptedAt', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true, example: null)),
            ], type: 'object'),
        ),
    ],
    type: 'object'
)]
class PrivacyPolicyResource extends JsonResource
{
    public function __construct(PrivacyPolicyWithAcceptance $resource)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        /** @var PrivacyPolicyWithAcceptance $this */
        return [
            'id' => $this->policy->id,
            'validFrom' => $this->policy->valid_at,
            'en' => $this->policy->body_md_en,
            'de' => $this->policy->body_md_de,
            'acceptedAt' => $this->acceptedAt,
            'hasOldAcceptance' => $this->hasOldAcceptance,
            'upcoming' => $this->upcomingPolicy !== null ? [
                'id' => $this->upcomingPolicy->id,
                'validFrom' => $this->upcomingPolicy->valid_at,
                'en' => $this->upcomingPolicy->body_md_en,
                'de' => $this->upcomingPolicy->body_md_de,
                'acceptedAt' => $this->upcomingAcceptedAt,
            ] : null,
        ];
    }
}
