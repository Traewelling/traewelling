<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Spec as OA;

#[OA\Schema(
    title: 'OAuthClientResource',
    description: 'OAuth application owned by the authenticated user',
    required: ['id', 'name', 'redirect', 'confidential', 'webhooksEnabled', 'authorizedWebhookUrl', 'privacyPolicyUrl', 'activeTokensCount', 'hasWebhooks', 'plainSecret', 'createdAt'],
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 42)),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'My App')),
        new OA\Property(property: 'redirect', schema: new OA\Schema(type: 'string', example: 'https://example.com/callback')),
        new OA\Property(property: 'confidential', schema: new OA\Schema(type: 'boolean', example: true)),
        new OA\Property(property: 'webhooksEnabled', schema: new OA\Schema(type: 'boolean', example: false)),
        new OA\Property(property: 'authorizedWebhookUrl', schema: new OA\Schema(type: 'string', example: 'https://example.com/webhook', nullable: true)),
        new OA\Property(property: 'privacyPolicyUrl', schema: new OA\Schema(type: 'string', example: 'https://example.com/privacy', nullable: true)),
        new OA\Property(property: 'activeTokensCount', schema: new OA\Schema(type: 'integer', example: 3)),
        new OA\Property(property: 'hasWebhooks', schema: new OA\Schema(type: 'boolean', example: true)),
        new OA\Property(property: 'plainSecret', schema: new OA\Schema(description: 'Only present immediately after creation or secret regeneration', type: 'string', example: 'abc123', nullable: true)),
        new OA\Property(property: 'createdAt', schema: new OA\Schema(type: 'string', format: 'date-time', example: '2026-01-01T00:00:00Z')),
    ],
    type: 'object'
)]
class OAuthClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'redirect' => $this->redirect,
            'confidential' => $this->isConfidential(),
            'webhooksEnabled' => (bool) $this->webhooks_enabled,
            'authorizedWebhookUrl' => $this->authorized_webhook_url,
            'privacyPolicyUrl' => $this->privacy_policy_url,
            'activeTokensCount' => $this->active_tokens_count ?? $this->tokens()->where('revoked', false)->count(),
            'hasWebhooks' => $this->has_webhooks ?? $this->webhooks()->exists(),
            'plainSecret' => $this->plain_secret,
            'createdAt' => $this->created_at->toIso8601String(),
        ];
    }
}
