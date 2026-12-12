<?php

declare(strict_types=1);

namespace App\Services\Mastodon;

use App\Exceptions\SocialAuth\InvalidMastodonException;
use App\Rules\SecureWebhookUrl;
use GuzzleHttp\RequestOptions;

class MastodonRequestOptions
{
    /**
     * Guzzle options for a request to the given url, which must be an https url of a public host.
     * Redirects are disabled and the host is pinned to the validated addresses.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidMastodonException
     */
    public static function for(string $url): array
    {
        $addresses = SecureWebhookUrl::resolveAllowedTargetAddresses($url);
        if ($addresses === null) {
            throw new InvalidMastodonException();
        }

        $options = [RequestOptions::ALLOW_REDIRECTS => false];

        $host = trim((string) parse_url($url, PHP_URL_HOST), '[]');
        if (!filter_var($host, FILTER_VALIDATE_IP)) {
            $port = parse_url($url, PHP_URL_PORT) ?? 443;
            $options['curl'][CURLOPT_RESOLVE] = [sprintf('%s:%d:%s', $host, $port, $addresses[0])];
        }

        return $options;
    }
}
