<?php

declare(strict_types=1);

namespace Tests\Feature\Social;

use App\Exceptions\SocialAuth\InvalidMastodonException;
use App\Models\MastodonServer;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Revolution\Mastodon\Facades\Mastodon;
use Tests\FeatureTestCase;

class MastodonTargetValidationTest extends FeatureTestCase
{
    use RefreshDatabase;

    public function test_requests_to_private_targets_are_refused(): void
    {
        Http::fake();

        foreach (['https://10.0.0.5', 'https://127.0.0.1:9443'] as $domain) {
            $this->assertThrows(
                fn () => Mastodon::domain($domain)->createApp('Träwelling', 'https://traewelling.test/callback', 'read'),
                InvalidMastodonException::class,
            );
        }

        Http::assertNothingSent();
    }

    public function test_redirects_are_not_followed(): void
    {
        $handler = new MockHandler([
            new Response(302, ['Location' => 'https://1.0.0.1/api/v1/apps']),
            new Response(200, ['Content-Type' => 'application/json'], '{"client_id":"id","client_secret":"secret"}'),
        ]);

        $info = Mastodon::domain('https://1.1.1.1')
            ->setClient(new Client(['handler' => HandlerStack::create($handler)]))
            ->createApp('Träwelling', 'https://traewelling.test/callback', 'read');

        $this->assertSame([], $info);
        $this->assertCount(1, $handler);
    }

    public function test_callback_refuses_private_target(): void
    {
        $server = MastodonServer::create([
            'domain' => 'https://10.0.0.5',
            'client_id' => 'client_id',
            'client_secret' => 'client_secret',
        ]);

        $this->withSession(['mastodon_domain' => $server->domain, 'mastodon_server' => $server])
            ->get('/callback/mastodon?code=code&state=state')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }
}
