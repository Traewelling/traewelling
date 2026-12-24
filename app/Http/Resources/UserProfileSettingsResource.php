<?php

namespace App\Http\Resources;

use App\Models\User;
use App\Services\ProfilePictureService;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'UserProfileSettings',
    required: [
        'uuid',
        'username',
        'displayName',
        'profilePicture',
        'privateProfile',
        'preventIndex',
        'defaultStatusVisibility',
        'privacyHideDays',
        'password',
        'email',
        'emailVerified',
        'profilePictureSet',
        'likesEnabled',
        'pointsEnabled',
        'profileLinks',
        'mapProvider',
        'timezone',
        'experimental',
        'friendCheckin',
        'mastodon',
        'mastodonVisibility',
        'bio',
    ],
    properties: [
        new OA\Property(property: 'uuid', schema: new OA\Schema(type: 'string', format: 'uuid')),
        new OA\Property(property: 'username', schema: new OA\Schema(type: 'string', example: 'Gertrud123')),
        new OA\Property(property: 'displayName', schema: new OA\Schema(type: 'string', example: 'Gertrud')),
        new OA\Property(
            property: 'profilePicture',
            schema: new OA\Schema(type: 'string', example: 'https://traewelling.de/@Gertrud123/picture'),
        ),
        new OA\Property(property: 'privateProfile', schema: new OA\Schema(type: 'boolean', example: false)),
        new OA\Property(
            property: 'preventIndex',
            schema: new OA\Schema(description: 'Did the user choose to prevent search engines from indexing their profile?', type: 'boolean', example: false),
        ),
        new OA\Property(
            property: 'defaultStatusVisibility',
            schema: new OA\Schema(ref: '#/components/schemas/StatusVisibility'),
        ),
        new OA\Property(
            property: 'privacyHideDays',
            schema: new OA\Schema(description: 'Number of days to hide the user\'s location history. Null if disabled.', type: 'integer', example: 1, nullable: true),
        ),
        new OA\Property(property: 'password', schema: new OA\Schema(type: 'boolean', example: true)),
        new OA\Property(property: 'email', schema: new OA\Schema(type: 'string', example: 'gertrud@traewelling.de')),
        new OA\Property(property: 'emailVerified', schema: new OA\Schema(type: 'boolean', example: true)),
        new OA\Property(property: 'profilePictureSet', schema: new OA\Schema(type: 'boolean', example: true)),
        new OA\Property(
            property: 'mastodon',
            schema: new OA\Schema(type: 'string', example: 'https://mastodon.social/@Gertrud123'),
        ),
        new OA\Property(
            property: 'mastodonVisibility',
            schema: new OA\Schema(ref: '#/components/schemas/MastodonVisibility'),
        ),
        new OA\Property(property: 'friendCheckin', schema: new OA\Schema(ref: '#/components/schemas/FriendCheckinSetting')),
        new OA\Property(property: 'likesEnabled', schema: new OA\Schema(type: 'boolean', example: true)),
        new OA\Property(property: 'pointsEnabled', schema: new OA\Schema(type: 'boolean', example: true)),
        new OA\Property(property: 'mapProvider', schema: new OA\Schema(ref: '#/components/schemas/MapProvider')),
        new OA\Property(property: 'timezone', schema: new OA\Schema(type: 'string', example: 'Europe/Berlin')),
        new OA\Property(property: 'bio', schema: new OA\Schema(type: 'string', example: 'Hi there! I am Gertrud!')),
        new OA\Property(
            property: 'profileLinks',
            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/ProfileLinkResource')),
        ),
        new OA\Property(
            property: 'experimental',
            schema: new OA\Schema(description: 'Experimental features enabled', type: 'boolean', example: false),
        ),
    ],
)]
class UserProfileSettingsResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var User $this */
        return [
            'uuid' => $this->uuid,
            'username' => $this->username,
            'displayName' => $this->name,
            'profilePicture' => resolve(ProfilePictureService::class)->getUrlForUserId($this->id),
            'privateProfile' => (bool) $this->private_profile,
            'preventIndex' => (bool) $this->prevent_index,
            'defaultStatusVisibility' => (int) $this->default_status_visibility->value,
            'privacyHideDays' => $this->privacy_hide_days ?: null,
            'password' => (bool) !empty($this->password),
            'email' => $this->email,
            'emailVerified' => !empty($this->email_verified_at),
            'profilePictureSet' => !empty($this->avatar),
            'mastodon' => $this->mastodon_url,
            'mastodonVisibility' => $this->socialProfile->mastodon_visibility->value,
            'friendCheckin' => $this->friend_checkin?->value,
            'likesEnabled' => (bool) $this->likes_enabled,
            'pointsEnabled' => (bool) $this->points_enabled,
            'mapProvider' => $this->mapprovider,
            'timezone' => $this->timezone,
            'experimental' => (bool) $this->hasRole('open-beta'),
            'bio' => $this->bio,
            'profileLinks' => ProfileLinkResource::collection($this->profileLinks),
        ];
    }
}
