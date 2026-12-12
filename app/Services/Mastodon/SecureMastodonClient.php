<?php

declare(strict_types=1);

namespace App\Services\Mastodon;

use App\Exceptions\SocialAuth\InvalidMastodonException;
use Revolution\Mastodon\MastodonClient;

class SecureMastodonClient extends MastodonClient
{
    /**
     * @throws InvalidMastodonException
     */
    public function call(string $method, string $api, array $options = []): array
    {
        return parent::call($method, $api, array_replace_recursive($options, MastodonRequestOptions::for($this->domain)));
    }
}
