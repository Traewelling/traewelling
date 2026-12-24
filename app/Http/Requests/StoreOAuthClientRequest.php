<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\SecureUrl;
use App\Rules\SecureWebhookUrl;
use Illuminate\Foundation\Http\FormRequest;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'StoreOAuthClientRequest',
    required: ['name', 'redirect'],
    properties: [
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'My App')),
        new OA\Property(property: 'redirect', schema: new OA\Schema(type: 'string', example: 'https://example.com/callback')),
        new OA\Property(property: 'confidential', schema: new OA\Schema(type: 'boolean', example: true)),
        new OA\Property(property: 'webhooksEnabled', schema: new OA\Schema(type: 'boolean', example: false)),
        new OA\Property(property: 'authorizedWebhookUrl', schema: new OA\Schema(type: 'string', example: 'https://example.com/webhook', nullable: true)),
        new OA\Property(property: 'privacyPolicyUrl', schema: new OA\Schema(type: 'string', example: 'https://example.com/privacy', nullable: true)),
    ],
    type: 'object'
)]
class StoreOAuthClientRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'redirect' => ['required', 'string', 'url', new SecureUrl()],
            'confidential' => ['boolean'],
            'webhooksEnabled' => ['boolean'],
            'authorizedWebhookUrl' => ['nullable', 'url', new SecureWebhookUrl()],
            'privacyPolicyUrl' => ['nullable', 'url', new SecureUrl()],
        ];
    }
}
