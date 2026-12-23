<?php

namespace App\Http\Requests;

use App\Enum\DataProvider;
use App\Enum\MapProvider;
use App\Enum\MastodonVisibility;
use App\Enum\ProfileLinkName;
use App\Enum\StatusVisibility;
use App\Enum\User\FriendCheckinSetting;
use App\Http\Resources\ProfileLinkResource;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'UpdateProfileInformationRequest',
    description: 'All fields are optional. Only send what you want to change.',
    properties: [
        new OA\Property(property: 'username', schema: new OA\Schema(type: 'string', example: 'gertrud123', maxLength: 25)),
        new OA\Property(property: 'displayName', schema: new OA\Schema(type: 'string', example: 'Gertrud', maxLength: 50)),
        new OA\Property(property: 'privateProfile', schema: new OA\Schema(type: 'boolean', example: false, nullable: true)),
        new OA\Property(property: 'preventIndex', schema: new OA\Schema(type: 'boolean', example: false, nullable: true)),
        new OA\Property(property: 'privacyHideDays', schema: new OA\Schema(type: 'integer', example: 1, nullable: true)),
        new OA\Property(property: 'defaultStatusVisibility', schema: new OA\Schema(ref: StatusVisibility::class, nullable: true)),
        new OA\Property(property: 'mastodonVisibility', schema: new OA\Schema(ref: MastodonVisibility::class, nullable: true)),
        new OA\Property(property: 'mapProvider', schema: new OA\Schema(ref: MapProvider::class, nullable: true)),
        new OA\Property(property: 'friendCheckin', schema: new OA\Schema(ref: FriendCheckinSetting::class, nullable: true)),
        new OA\Property(property: 'likesEnabled', schema: new OA\Schema(type: 'boolean', example: true, nullable: true)),
        new OA\Property(property: 'pointsEnabled', schema: new OA\Schema(type: 'boolean', example: true, nullable: true)),
        new OA\Property(property: 'bio', schema: new OA\Schema(type: 'string', example: 'Hi there! I am Gertrud!', nullable: true, maxLength: 255)),
        new OA\Property(property: 'experimental', schema: new OA\Schema(description: 'Experimental features enabled', type: 'boolean', example: false)),
        new OA\Property(property: 'profileLinks', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: ProfileLinkResource::class), nullable: true)),
        new OA\Property(property: 'timezone', schema: new OA\Schema(type: 'string', example: 'Europe/Berlin')),
        new OA\Property(property: 'language', schema: new OA\Schema(type: 'string', example: 'de')),
    ],
)]
class UpdateProfileInformationRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('bio') && $this->bio !== null) {
            $this->merge(['bio' => strip_tags($this->bio)]);
        }
    }

    public function rules(): array
    {
        return [
            'username' => [
                'sometimes', 'string', 'max:25', 'regex:/^[a-zA-Z0-9_]*$/',
                Rule::unique('users', 'username')->ignore($this->user()->id),
            ],
            'displayName' => ['sometimes', 'string', 'max:50'],
            'privateProfile' => ['sometimes', 'boolean', 'nullable'],
            'preventIndex' => ['sometimes', 'boolean', 'nullable'],
            'privacyHideDays' => ['sometimes', 'integer', 'nullable', 'gte:1', 'lte:365'],
            'defaultStatusVisibility' => [
                'sometimes',
                'nullable',
                new Enum(StatusVisibility::class),
            ],
            'mastodonVisibility' => [
                'sometimes',
                'nullable',
                new Enum(MastodonVisibility::class),
            ],
            'mapProvider' => ['sometimes', 'nullable', new Enum(MapProvider::class)],
            'dataProvider' => ['sometimes', 'nullable', new Enum(DataProvider::class)],
            'friendCheckin' => ['sometimes', 'nullable', new Enum(FriendCheckinSetting::class)],
            'likesEnabled' => ['sometimes', 'nullable', 'boolean'],
            'pointsEnabled' => ['sometimes', 'nullable', 'boolean'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:255'],
            'experimental' => ['sometimes', 'boolean', 'nullable'],
            'profileLinks' => ['sometimes', 'nullable', 'array'],
            'profileLinks.*.name' => ['required_with:profileLinks', 'string', new Enum(ProfileLinkName::class)],
            'profileLinks.*.url' => ['required_with:profileLinks', 'string', 'url', 'max:255'],
            'timezone' => ['sometimes', 'string', Rule::in(DateTimeZone::listIdentifiers())],
            'language' => ['sometimes', 'string', Rule::in(array_keys(config('app.locales')))],
        ];
    }
}
