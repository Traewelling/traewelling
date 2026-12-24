<?php

declare(strict_types=1);

namespace App\Http\Resources\v2;

use App\Enum\ProfileLinkName;
use App\Http\Controllers\Backend\Social\MastodonProfileDetails;
use App\Http\Resources\ProfileLinkResource;
use App\Models\ProfileLink;
use App\Models\User;
use App\Services\ProfilePictureService;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use OpenApi\Spec as OA;

#[OA\Schema(
    schema: 'LightUserResourceV2',
    required: ['id', 'displayName', 'username', 'pictureUrl', 'links'],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000')),
        new OA\Property(property: 'displayName', schema: new OA\Schema(type: 'string', example: 'Gertrud')),
        new OA\Property(property: 'username', schema: new OA\Schema(type: 'string', example: 'Gertrud123')),
        new OA\Property(property: 'pictureUrl', schema: new OA\Schema(type: 'string', example: 'https://traewelling.de/@Gertrud123/picture')),
        new OA\Property(property: 'links', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: ProfileLinkResource::class))),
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
            'pictureUrl' => resolve(ProfilePictureService::class)->getUrl($user),
            'links' => ProfileLinkResource::collection($this->getProfileLinks($user)),
        ];
    }

    /**
     * @return Collection<int, ProfileLink>
     */
    private function getProfileLinks(User $user): Collection
    {
        $links = $user->profileLinks;
        if ($links->contains(fn (ProfileLink $link) => $link->name === ProfileLinkName::MASTODON)) {
            return $links;
        }

        // mastodon can be added manually or with a linked account...
        $mastodonUrl = new MastodonProfileDetails($user)->getStoredProfileUrl();
        if ($mastodonUrl === null) {
            return $links;
        }

        return $links->concat([new ProfileLink(['name' => ProfileLinkName::MASTODON, 'url' => $mastodonUrl])]);
    }
}
