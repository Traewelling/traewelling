<?php

declare(strict_types=1);

namespace App\Http\Resources;

use OpenApi\Spec as OA;

/** Shared OA schema for Laravel pagination links. Not a real resource. */
#[OA\Schema(
    schema: 'Links',
    title: 'Links',
    description: 'Pagination links',
    required: ['first', 'last', 'prev', 'next'],
    properties: [
        new OA\Property(property: 'first', schema: new OA\Schema(type: 'string', format: 'uri', example: 'https://traewelling.de/api/v1/ENDPOINT?page=1', nullable: true)),
        new OA\Property(property: 'last', schema: new OA\Schema(type: 'string', format: 'uri', example: null, nullable: true)),
        new OA\Property(property: 'prev', schema: new OA\Schema(type: 'string', format: 'uri', example: null, nullable: true)),
        new OA\Property(property: 'next', schema: new OA\Schema(type: 'string', format: 'uri', example: 'https://traewelling.de/api/v1/ENDPOINT?page=2', nullable: true)),
    ],
)]
class LinksResource {}
