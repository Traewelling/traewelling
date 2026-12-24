<?php

namespace App\Http\Resources;

use App\Models\User;
use App\Services\ProfilePictureService;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'User',
    description: 'User model',
    required: [
        'id',
        'uuid',
        'displayName',
        'username',
        'profilePicture',
        'totalDistance',
        'totalDuration',
        'points',
        'mastodonUrl',
        'privateProfile',
        'points_enabled',
        'likes_enabled',
        'pointsEnabled',
        'userInvisibleToMe',
        'muted',
        'blocked',
        'following',
        'followPending',
        'followedBy',
        'preventIndex',
        'bio',
        'profileLinks',
    ],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(description: 'ID', type: 'integer', example: 1)),
        new OA\Property(property: 'uuid', schema: new OA\Schema(description: 'UUID', type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000')),
        new OA\Property(
            property: 'displayName',
            schema: new OA\Schema(description: 'Display name of the user', example: 'Gertrud'),
        ),
        new OA\Property(
            property: 'username',
            schema: new OA\Schema(description: 'username of user', example: 'Gertrud123'),
        ),
        new OA\Property(
            property: 'profilePicture',
            schema: new OA\Schema(description: 'URL of the profile picture of the user', example: 'https://traewelling.de/@Gertrud123/picture'),
        ),
        new OA\Property(
            property: 'totalDistance',
            schema: new OA\Schema(description: 'distance travelled in meters', type: 'integer', example: 12345),
        ),
        new OA\Property(
            property: 'totalDuration',
            schema: new OA\Schema(description: 'duration travelled in minutes', type: 'integer', example: 6),
        ),
        new OA\Property(
            property: 'points',
            schema: new OA\Schema(description: 'Current points of the last 7 days', type: 'integer', example: 300),
        ),
        new OA\Property(
            property: 'mastodonUrl',
            schema: new OA\Schema(description: 'URL to the Mastodon profile of the user', example: 'https://social.traewelling.org/@traewelling', nullable: true),
        ),
        new OA\Property(
            property: 'privateProfile',
            schema: new OA\Schema(description: 'is this profile set to private?', type: 'boolean', example: false),
        ),
        new OA\Property(
            property: 'points_enabled',
            schema: new OA\Schema(description: 'Does this profile allow points? Only offer the UI to show points at any status if this setting is set to true. If set to false, the points will always be displayed as 0', type: 'boolean', example: true),
        ),
        new OA\Property(
            property: 'likes_enabled',
            schema: new OA\Schema(description: 'Does this profile allow likes? Only offer the UI to like any status if this setting is set to true. If set to false, the likes API will return 403.', type: 'boolean', example: true),
        ),
        new OA\Property(
            property: 'pointsEnabled',
            schema: new OA\Schema(description: 'Does this profile allow points? Only offer the UI to show points at any status if this setting is set to true. If set to false, the points will always be displayed as 0', type: 'boolean', example: true),
        ),
        new OA\Property(
            property: 'userInvisibleToMe',
            schema: new OA\Schema(description: 'Can the currently authenticated user see the statuses of this user?', type: 'boolean', example: false),
        ),
        new OA\Property(
            property: 'muted',
            schema: new OA\Schema(description: 'Is this user muted by the currently authenticated user?', type: 'boolean', example: false),
        ),
        new OA\Property(
            property: 'blocked',
            schema: new OA\Schema(description: 'Is this user blocked by the currently authenticated user?', type: 'boolean', example: false),
        ),
        new OA\Property(
            property: 'following',
            schema: new OA\Schema(description: 'Does the currently authenticated user follow this user?', type: 'boolean', example: false),
        ),
        new OA\Property(
            property: 'followPending',
            schema: new OA\Schema(description: 'Is there a currently pending follow request?', type: 'boolean', example: false),
        ),
        new OA\Property(
            property: 'followedBy',
            schema: new OA\Schema(description: 'Is the user following you?', type: 'boolean', example: false),
        ),
        new OA\Property(
            property: 'preventIndex',
            schema: new OA\Schema(description: 'Did the user choose to prevent search engines from indexing their profile?', type: 'boolean', example: false),
        ),
        new OA\Property(
            property: 'bio',
            schema: new OA\Schema(description: 'Bio of the user', type: 'string', example: 'Hi there! I am Gertrud!', nullable: true),
        ),
        new OA\Property(
            property: 'profileLinks',
            schema: new OA\Schema(description: 'Profile links of the user', type: 'array', items: new OA\Schema\Items(ref: '#/components/schemas/ProfileLinkResource')),
        ),
    ],
)]
class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var User $this */
        $pointsEnabled = $request->user()?->points_enabled ?? true;

        return [
            'id' => (int) $this->id,
            'uuid' => (string) $this->uuid,
            'displayName' => (string) $this->name,
            'username' => (string) $this->username,
            'profilePicture' => resolve(ProfilePictureService::class)->getUrlForUserId($this->id),
            'totalDistance' => (float) $this->train_distance,
            'totalDuration' => (int) $this->train_duration,
            'points' => (int) $pointsEnabled ? $this->points : 0,
            'mastodonUrl' => $this->mastodonUrl ?? null,
            'privateProfile' => (bool) $this->private_profile,
            'preventIndex' => $this->prevent_index,
            'likes_enabled' => $this->likes_enabled,
            'pointsEnabled' => $this->points_enabled,
            'userInvisibleToMe' => (bool) $request->user()?->cannot('view', User::find($this->id)),
            'muted' => (bool) $this->muted,
            'blocked' => (bool) $this->is_blocked_by_auth_user,
            'following' => (bool) $this->following,
            'followPending' => (bool) $this->followPending,
            'followedBy' => (bool) $this->followedBy,
            'bio' => $this->bio,
            'profileLinks' => ProfileLinkResource::collection($this->profileLinks),
        ];
    }
}
