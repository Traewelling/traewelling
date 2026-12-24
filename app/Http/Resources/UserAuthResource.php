<?php

namespace App\Http\Resources;

use App\Models\Checkin;
use App\Models\User;
use App\Services\ProfilePictureService;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'UserAuth',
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
        'preventIndex',
        'likes_enabled',
        'pointsEnabled',
        'mapProvider',
        'home',
        'language',
        'defaultStatusVisibility',
        'roles',
        'recentGdprExport',
    ],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: '1')),
        new OA\Property(property: 'uuid', schema: new OA\Schema(description: 'UUID', type: 'string', format: 'uuid', example: '00000000-0000-0000-0000-000000000000')),
        new OA\Property(property: 'displayName', schema: new OA\Schema(type: 'string', example: 'Gertrud')),
        new OA\Property(property: 'username', schema: new OA\Schema(type: 'string', example: 'Gertrud123')),
        new OA\Property(
            property: 'profilePicture',
            schema: new OA\Schema(type: 'string', example: 'https://traewelling.de/@Gertrud123/picture'),
        ),
        new OA\Property(property: 'totalDistance', schema: new OA\Schema(type: 'integer', example: '100')),
        new OA\Property(property: 'totalDuration', schema: new OA\Schema(type: 'integer', example: '100')),
        new OA\Property(property: 'points', schema: new OA\Schema(type: 'integer', example: '100')),
        new OA\Property(
            property: 'mastodonUrl',
            schema: new OA\Schema(type: 'string', example: 'https://mastodon.social/@Gertrud123', nullable: true),
        ),
        new OA\Property(property: 'privateProfile', schema: new OA\Schema(type: 'boolean', example: false)),
        new OA\Property(property: 'preventIndex', schema: new OA\Schema(type: 'boolean', example: false)),
        new OA\Property(property: 'likes_enabled', schema: new OA\Schema(type: 'boolean', example: true)),
        new OA\Property(property: 'pointsEnabled', schema: new OA\Schema(type: 'boolean', example: true)),
        new OA\Property(property: 'mapProvider', schema: new OA\Schema(type: 'string', example: 'default')),
        new OA\Property(
            property: 'home',
            schema: new OA\Schema(ref: StationResource::class, type: 'object', nullable: true),
        ),
        new OA\Property(property: 'language', schema: new OA\Schema(type: 'string', example: 'de')),
        new OA\Property(property: 'defaultStatusVisibility', schema: new OA\Schema(type: 'integer', example: 0)),
        new OA\Property(
            property: 'roles',
            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'string'), example: ['admin', 'open-beta', 'closed-beta']),
        ),
        new OA\Property(property: 'recentGdprExport', schema: new OA\Schema(type: 'string', format: 'date-time', example: '2024-01-01T00:00:00Z', nullable: true)),
    ],
)]
class UserAuthResource extends JsonResource
{
    private function getCheckinStats(): object
    {
        return Checkin::where('user_id', $this->id)
            ->selectRaw('SUM(distance) as total_distance, SUM(duration) as total_duration, SUM(CASE WHEN departure >= ? THEN points ELSE 0 END) as recent_points', [
                Carbon::now()->subDays(7)->format('Y-m-d H:i:s'),
            ])
            ->first();
    }

    public function toArray($request): array
    {
        $pointsEnabled = $request->user()?->points_enabled ?? true;
        $stats = $this->getCheckinStats();

        /** @var User $this */
        return [
            'id' => (int) $this->id,
            'uuid' => (string) $this->uuid,
            'displayName' => (string) $this->name,
            'username' => (string) $this->username,
            'profilePicture' => resolve(ProfilePictureService::class)->getUrlForUserId($this->id),
            'totalDistance' => (float) $stats->total_distance,
            'totalDuration' => (int) $stats->total_duration,
            'points' => (int) ($pointsEnabled ? $stats->recent_points : 0),
            'mastodonUrl' => $this->mastodonUrl ?? null,
            'privateProfile' => (bool) $this->private_profile,
            'preventIndex' => $this->prevent_index,
            'likes_enabled' => $this->likes_enabled,
            'pointsEnabled' => $pointsEnabled,
            'mapProvider' => $this->mapprovider ?? 'default',
            'home' => new StationResource($this->home),
            'language' => $this->language,
            'defaultStatusVisibility' => $this->default_status_visibility,
            'roles' => $this->roles->pluck('name'),
            'recentGdprExport' => $this->recent_gdpr_export?->toIso8601String(),
        ];
    }
}
