<?php

declare(strict_types=1);

namespace App\Http\Resources\v2;

use App\Models\Mention;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    schema: 'MentionResourceV2',
    required: ['user', 'offset', 'length'],
    properties: [
        new OA\Property(property: 'user', schema: new OA\Schema(ref: LightUserResource::class)),
        new OA\Property(property: 'offset', schema: new OA\Schema(description: 'Position of the mention in the text, in Unicode code points', type: 'integer', example: 6)),
        new OA\Property(property: 'length', schema: new OA\Schema(description: 'Length of the mention in the text, in Unicode code points', type: 'integer', example: 11)),
    ],
)]
class MentionResource extends JsonResource
{
    public function __construct(Mention $mention, private readonly string $text)
    {
        parent::__construct($mention);
    }

    public function toArray($request): array
    {
        /** @var Mention $mention */
        $mention = $this->resource;

        return [
            'user' => new LightUserResource($mention->mentioned),
            'offset' => mb_strlen(substr($this->text, 0, $mention->position)),
            'length' => mb_strlen(substr($this->text, $mention->position, $mention->length)),
        ];
    }
}
