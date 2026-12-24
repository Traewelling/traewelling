<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use App\Services\ProfilePictureService;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;
use Spatie\Permission\Models\Role;

#[OA\Schema(
    title: 'AdminUserResource',
    required: [
        'id', 'uuid', 'username', 'displayName', 'email', 'emailVerifiedAt', 'hasPassword', 'mastodonUrl',
        'profilePictureUrl', 'bio', 'profileLinks', 'privateProfile', 'preventIndex', 'timezone', 'language',
        'lastLogin', 'createdAt', 'trainDistance', 'trainDuration', 'points',
        'roles', 'allRoles', 'mailChanges',
        'privacyPolicyCurrent', 'privacyPolicyFuture', 'privacyPolicyFutureExists',
        'recentStatuses',
    ],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'uuid', schema: new OA\Schema(type: 'string', format: 'uuid')),
        new OA\Property(property: 'username', schema: new OA\Schema(type: 'string')),
        new OA\Property(property: 'displayName', schema: new OA\Schema(type: 'string')),
        new OA\Property(property: 'email', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'emailVerifiedAt', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true)),
        new OA\Property(property: 'hasPassword', schema: new OA\Schema(type: 'boolean')),
        new OA\Property(property: 'mastodonUrl', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(
            property: 'profilePictureUrl',
            schema: new OA\Schema(description: 'URL of the uploaded profile picture. Null if the user has no uploaded picture.', type: 'string', nullable: true),
        ),
        new OA\Property(property: 'bio', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'profileLinks', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: ProfileLinkResource::class))),
        new OA\Property(property: 'privateProfile', schema: new OA\Schema(type: 'boolean')),
        new OA\Property(property: 'preventIndex', schema: new OA\Schema(type: 'boolean')),
        new OA\Property(property: 'timezone', schema: new OA\Schema(type: 'string')),
        new OA\Property(property: 'language', schema: new OA\Schema(type: 'string', nullable: true)),
        new OA\Property(property: 'lastLogin', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true)),
        new OA\Property(property: 'createdAt', schema: new OA\Schema(type: 'string', format: 'date-time')),
        new OA\Property(property: 'trainDistance', schema: new OA\Schema(type: 'number', description: 'Total distance in metres')),
        new OA\Property(property: 'trainDuration', schema: new OA\Schema(type: 'number', description: 'Total duration in minutes')),
        new OA\Property(property: 'points', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'roles', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'string'))),
        new OA\Property(
            property: 'allRoles',
            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(
                required: ['name', 'permissions'],
                properties: [
                    new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
                    new OA\Property(property: 'permissions', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'string'))),
                ],
                type: 'object',
            )),
        ),
        new OA\Property(
            property: 'mailChanges',
            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(
                required: ['id', 'oldEmail', 'newEmail', 'createdAt'],
                properties: [
                    new OA\Property(property: 'id', schema: new OA\Schema(type: 'string')),
                    new OA\Property(property: 'oldEmail', schema: new OA\Schema(type: 'string')),
                    new OA\Property(property: 'newEmail', schema: new OA\Schema(type: 'string')),
                    new OA\Property(property: 'createdAt', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true)),
                ],
                type: 'object',
            )),
        ),
        new OA\Property(property: 'privacyPolicyCurrent', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true)),
        new OA\Property(property: 'privacyPolicyFuture', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true)),
        new OA\Property(property: 'privacyPolicyFutureExists', schema: new OA\Schema(type: 'boolean')),
        new OA\Property(
            property: 'recentStatuses',
            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: AdminStatusResource::class)),
        ),
    ],
)]
class AdminUserResource extends JsonResource
{
    public function toArray($request): array
    {
        /** @var User $this */
        return [
            'id' => (int) $this->id,
            'uuid' => $this->uuid,
            'username' => $this->username,
            'displayName' => $this->name,
            'email' => $this->email,
            'emailVerifiedAt' => $this->email_verified_at?->toIso8601String(),
            'hasPassword' => $this->password !== null,
            'mastodonUrl' => $this->mastodonUrl,
            'profilePictureUrl' => resolve(ProfilePictureService::class)->getUploadedUrl($this->resource),
            'bio' => $this->bio,
            'profileLinks' => ProfileLinkResource::collection($this->profileLinks),
            'privateProfile' => (bool) $this->private_profile,
            'preventIndex' => (bool) $this->prevent_index,
            'timezone' => $this->timezone,
            'language' => $this->language,
            'lastLogin' => $this->last_login?->toIso8601String(),
            'createdAt' => $this->created_at->toIso8601String(),
            'trainDistance' => (float) $this->train_distance,
            'trainDuration' => (float) $this->train_duration,
            'points' => (int) $this->points,
            'roles' => $this->getRoleNames()->values()->toArray(),
            'allRoles' => Role::with('permissions')->get()->map(fn ($role) => [
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->values()->toArray(),
            ])->values()->toArray(),
            'mailChanges' => $this->whenLoaded('mailChanges', fn () => $this->mailChanges
                ->map(fn ($mc) => [
                    'id' => $mc->id,
                    'oldEmail' => $mc->old_email,
                    'newEmail' => $mc->new_email,
                    'createdAt' => $mc->created_at?->toIso8601String(),
                ])->values()->toArray()),
            'privacyPolicyCurrent' => $this->getAttribute('privacyPolicyCurrent'),
            'privacyPolicyFuture' => $this->getAttribute('privacyPolicyFuture'),
            'privacyPolicyFutureExists' => (bool) $this->getAttribute('privacyPolicyFutureExists'),
            'recentStatuses' => $this->whenLoaded(
                'statuses',
                fn () => AdminStatusResource::collection($this->statuses),
            ),
        ];
    }
}
