<?php

namespace App\Dto\ConfigurationInformation;

use App\Traits\JsonResponseObject;
use OpenApi\Spec as OA;

#[OA\Schema(
    schema: 'ConfigurationInformation',
    description: 'Holds configuration information about the application.',
    required: ['appName', 'appDebug', 'appUrl', 'features', 'languages', 'version', 'gdprExportCooldown', 'legalNotice'],
    properties: [
        new OA\Property(
            property: 'appName',
            schema: new OA\Schema(description: 'The name of the application.', type: 'string', example: 'Träwelling')
        ),
        new OA\Property(
            property: 'appDebug',
            schema: new OA\Schema(description: 'Indicates whether the application is in debug mode.', type: 'boolean', example: false)
        ),
        new OA\Property(
            property: 'appUrl',
            schema: new OA\Schema(description: 'The base URL of the application.', type: 'string', example: 'https://traewelling.de')
        ),
        new OA\Property(
            property: 'version',
            schema: new OA\Schema(description: 'The current version of the application.', type: 'string', example: '1.0.0')
        ),
        new OA\Property(
            property: 'features',
            schema: new OA\Schema(description: 'A list of configuration features available in the application.', type: 'array', items: new OA\Schema\Items(ref: ConfigurationFeature::class))
        ),
        new OA\Property(
            property: 'languages',
            schema: new OA\Schema(description: 'A list of supported languages in the application.', type: 'array', items: new OA\Schema\Items(ref: Language::class))
        ),
        new OA\Property(
            property: 'gdprExportCooldown',
            schema: new OA\Schema(description: 'Cooldown time in days between gdpr exports', type: 'integer'),
        ),
        new OA\Property(property: 'legalNotice', schema: new OA\Schema(ref: LegalNotice::class)),
    ],
    type: 'object'
)]
readonly class ConfigurationInformation implements \JsonSerializable
{
    use JsonResponseObject;

    public function __construct(
        public string $appName,
        public bool $appDebug,
        public string $appUrl,
        public string $version,
        public int $gdprExportCooldown,
        public LegalNotice $legalNotice,
        public array $features = [],
        public array $languages = [],
    ) {}
}
