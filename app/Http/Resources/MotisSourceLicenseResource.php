<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\MotisSourceLicense;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'MotisSourceLicense',
    description: 'A transit data source used by this instance, with its license information.',
    required: ['name', 'humanName', 'country', 'sourceUrl', 'spdx', 'licenseUrl', 'attributionText', 'active', 'forceActive', 'manualLicense'],
    properties: [
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'de-DELFI', nullable: true)),
        new OA\Property(property: 'humanName', schema: new OA\Schema(type: 'string', example: 'DELFI e.V.', nullable: true)),
        new OA\Property(property: 'country', schema: new OA\Schema(type: 'string', example: 'de', nullable: true)),
        new OA\Property(property: 'sourceUrl', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'spdx', schema: new OA\Schema(type: 'string', example: 'CC-BY-4.0', nullable: true)),
        new OA\Property(property: 'licenseUrl', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'attributionText', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'active', schema: new OA\Schema(type: 'boolean')),
        new OA\Property(property: 'forceActive', schema: new OA\Schema(type: 'boolean')),
        new OA\Property(
            property: 'manualLicense',
            schema: new OA\Schema(properties: [
                new OA\Property(property: 'humanName', schema: new OA\Schema(type: 'string', nullable: true)),
                new OA\Property(property: 'licenseUrl', schema: new OA\Schema(type: 'string', nullable: true)),
            ], type: 'object', nullable: true),
        ),
    ],
)]
class MotisSourceLicenseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        /** @var MotisSourceLicense $this */
        return [
            'name' => $this->name,
            'humanName' => $this->human_name,
            'country' => $this->country,
            'sourceUrl' => $this->source_url,
            'spdx' => $this->spdx,
            'licenseUrl' => $this->license_url,
            'attributionText' => $this->attribution_text,
            'active' => (bool) $this->active,
            'forceActive' => (bool) $this->force_active,
            'manualLicense' => $this->manualLicense === null ? null : [
                'humanName' => $this->manualLicense->human_name,
                'licenseUrl' => $this->manualLicense->license_url,
            ],
        ];
    }
}
