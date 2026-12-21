<?php

declare(strict_types=1);

namespace App\Http\Resources\v2;

use App\Models\User;
use App\Services\ProfilePictureService;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'LightUserResourceV2',
    required: ['id', 'displayName', 'username', 'profilePicture'],
    properties: [
        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000'),
        new OA\Property(property: 'displayName', type: 'string', example: 'Gertrud'),
        new OA\Property(property: 'username', type: 'string', example: 'Gertrud123'),
        new OA\Property(property: 'profilePicture', type: 'string', example: 'https://traewelling.de/@Gertrud123/picture'),
    ],
)]
class LightUserResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return [
            'id' => (string) $user->uuid,
            'displayName' => (string) $user->name,
            'username' => (string) $user->username,
            'profilePicture' => resolve(ProfilePictureService::class)->getUrl($user),
        ];
    }
}
