<?php

namespace App\Dto\ConfigurationInformation;

use App\Enum\ConfigurationFeatureEnum;
use App\Traits\JsonResponseObject;
use OpenApi\Spec as OA;

#[OA\Schema(
    schema: 'Feature',
    description: 'Represents a configuration feature and its status.',
    required: ['name', 'enabled'],
    properties: [
        new OA\Property(property: 'name', schema: new OA\Schema(ref: ConfigurationFeatureEnum::class)),
        new OA\Property(
            property: 'enabled',
            schema: new OA\Schema(description: 'Indicates whether the feature is enabled.', type: 'boolean'),
        ),
    ]
)]
readonly class ConfigurationFeature implements \JsonSerializable
{
    use JsonResponseObject;

    public function __construct(
        public ConfigurationFeatureEnum $name,
        public bool $enabled,
    ) {}
}
