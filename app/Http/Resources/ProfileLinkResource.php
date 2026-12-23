<?php

namespace App\Http\Resources;

use App\Models\ProfileLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'ProfileLinkResource',
    description: 'ProfileLinkResource',
    required: ['name', 'url'],
    properties: [
        new OA\Property(
            property: 'name',
            schema: new OA\Schema(type: 'string', example: 'website', enum: ['website', 'instagram', 'bluesky', 'facebook', 'mastodon', 'tiktok', 'github']),
        ),
        new OA\Property(property: 'url', schema: new OA\Schema(type: 'string', example: 'https://traewelling.de')),
    ],
)]
class ProfileLinkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var ProfileLink $model */
        $model = $this->resource;

        return [
            'name' => $model->name->value,
            'url' => $model->url,
        ];
    }
}
