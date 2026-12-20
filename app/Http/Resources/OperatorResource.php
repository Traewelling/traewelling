<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Operator;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * @deprecated use v2\OperatorResource instead
 */
#[OA\Schema(
    schema: 'OperatorResource',
    required: ['type', 'id', 'uuid', 'name', 'identifiers'],
    properties: [
        new OA\Property(property: 'type', type: 'string', example: 'operator'),
        new OA\Property(
            property: 'id',
            description: 'Numeric legacy ID. Use `uuid` instead.',
            type: 'integer',
            example: 1,
            deprecated: true
        ),
        new OA\Property(property: 'uuid', description: 'Stable UUID identifier for this operator.', type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000'),
        new OA\Property(property: 'name', type: 'string', example: 'DB Regio AG Nord'),
        new OA\Property(
            property: 'identifiers',
            type: 'array',
            items: new OA\Items(ref: OperatorIdentifierResource::class),
        ),
    ],
    deprecated: false,
)]
class OperatorResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var Operator $this */
        return [
            'type' => 'operator', // @see https://github.com/public-transport/friendly-public-transport-format/tree/master/spec
            'id' => $this->legacy_id,
            'uuid' => $this->id,
            'name' => $this->name,
            'identifiers' => $this->whenLoaded('identifiers', fn () => OperatorIdentifierResource::collection($this->identifiers)),
        ];
    }
}
