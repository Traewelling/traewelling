<?php

declare(strict_types=1);

namespace App\Http\Requests\admin;

use App\Enum\ProfileLinkName;
use App\Models\User;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('adminViewAny', User::class);
    }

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
                Rule::unique('users', 'username')->ignore($this->route('id')),
            ],
            'displayName' => ['sometimes', 'string', 'max:50'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:255'],
            'profileLinks' => ['sometimes', 'array'],
            'profileLinks.*.name' => ['required_with:profileLinks', 'string', new Enum(ProfileLinkName::class)],
            'profileLinks.*.url' => ['required_with:profileLinks', 'string', 'url', 'max:255'],
            'privateProfile' => ['sometimes', 'boolean'],
            'preventIndex' => ['sometimes', 'boolean'],
            'timezone' => ['sometimes', 'string', Rule::in(DateTimeZone::listIdentifiers())],
            'language' => ['sometimes', 'string', Rule::in(array_keys(config('app.locales')))],
        ];
    }
}
