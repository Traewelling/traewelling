<?php

declare(strict_types=1);

namespace Tests\Feature\APIv2;

use App\Enum\Business;
use App\Enum\StatusVisibility;
use App\Models\Checkin;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\ApiTestCase;

class StatusTest extends ApiTestCase
{
    use RefreshDatabase;

    public function test_status_update(): void
    {
        $user = User::factory()->create();
        $this->actAsApiUserWithAllScopes($user);
        $checkin = Checkin::factory(['user_id' => $user->id])->create();
        $status = $checkin->status;
        $uri = '/api/v2/statuses/' . $status->uuid;
        $event = Event::factory()->create();
        $alice = User::factory(['username' => 'alice'])->create();
        $bob = User::factory(['username' => 'bob'])->create();
        $body = 'Grüße an @alice 🚆 und @bob';

        $response = $this->putJson($uri, $this->payload($checkin, [
            'body' => $body,
            'business' => Business::BUSINESS->value,
            'visibility' => StatusVisibility::FOLLOWERS->value,
            'eventId' => $event->uuid,
            'manualDeparture' => $checkin->departure->toIso8601String(),
        ]))
            ->assertOk()
            ->assertJsonMissingPath('disclaimer')
            ->assertJsonPath('data.id', $status->uuid)
            ->assertJsonPath('data.body.text', $body)
            ->assertJsonCount(2, 'data.body.mentions')
            ->assertJsonPath('data.body.mentions.0.user.id', $alice->uuid)
            ->assertJsonPath('data.body.mentions.0.offset', 9)
            ->assertJsonPath('data.body.mentions.0.length', 6)
            ->assertJsonPath('data.body.mentions.1.user.id', $bob->uuid)
            ->assertJsonPath('data.body.mentions.1.offset', 22)
            ->assertJsonPath('data.body.mentions.1.length', 4)
            ->assertJsonPath('data.business', Business::BUSINESS->value)
            ->assertJsonPath('data.visibility', StatusVisibility::FOLLOWERS->value)
            ->assertJsonPath('data.event.id', $event->uuid)
            ->assertJsonPath('data.event.begin', ($event->event_start ?? $event->checkin_start)->toDateString())
            ->assertJsonPath('data.user.id', $user->uuid)
            ->assertJsonPath('data.likes', ['count' => 0, 'liked' => false, 'likable' => true])
            ->assertJsonPath('data.ticket', null)
            ->assertJsonPath('data.moderation', ['notes' => null, 'lockVisibility' => false, 'hideBody' => false]);
        $response->assertJsonPath('data.manualDeparture', $checkin->refresh()->manual_departure->toIso8601ZuluString());

        $status->update(['lock_visibility' => true, 'hide_body' => true]);
        $this->putJson($uri, $this->payload($checkin, [
            'body' => null,
            'eventId' => null,
            'visibility' => StatusVisibility::PUBLIC->value,
            'manualDeparture' => null,
        ]))
            ->assertOk()
            ->assertJsonPath('data.body', null)
            ->assertJsonPath('data.event', null)
            ->assertJsonPath('data.moderation.lockVisibility', true);

        $status->refresh();
        $this->assertNull($status->body);
        $this->assertNull($status->event_id);
        $this->assertSame(StatusVisibility::FOLLOWERS, $status->visibility);
        $this->assertNull($checkin->refresh()->manual_departure);

        $this->putJson($uri, ['body' => 'new body'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['business', 'visibility', 'eventId', 'originStopoverId', 'destinationStopoverId', 'manualDeparture', 'manualArrival']);
        $this->putJson($uri, $this->payload($checkin, ['eventId' => '00000000-0000-0000-0000-000000000000']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('eventId');
        $this->putJson($uri, $this->payload($checkin, ['manualArrival' => now()->addDays(3)->toIso8601String()]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('manualArrival');
    }

    public function test_status_update_changes_origin_and_destination(): void
    {
        $user = User::factory()->create();
        $this->actAsApiUserWithAllScopes($user);
        $checkin = Checkin::factory(['user_id' => $user->id])->create();
        $uri = '/api/v2/statuses/' . $checkin->status->uuid;
        $stopovers = $checkin->trip->stopovers;

        $this->putJson($uri, $this->payload($checkin, [
            'originStopoverId' => $stopovers[1]->uuid,
            'destinationStopoverId' => $stopovers[2]->uuid,
        ]))
            ->assertOk()
            ->assertJsonPath('data.trip.id', $checkin->trip->uuid)
            ->assertJsonPath('data.trip.sourceTripId', $checkin->trip->trip_id)
            ->assertJsonPath('data.origin.id', $stopovers[1]->uuid)
            ->assertJsonPath('data.origin.departure.time.planned', $stopovers[1]->departure_planned->toIso8601ZuluString())
            ->assertJsonPath('data.origin.station.id', $stopovers[1]->station->uuid)
            ->assertJsonPath('data.destination.id', $stopovers[2]->uuid);

        $checkin->refresh();
        $this->assertSame($stopovers[1]->id, $checkin->origin_stopover_id);
        $this->assertSame($stopovers[2]->id, $checkin->destination_stopover_id);
        $this->assertTrue($checkin->departure->eq($stopovers[1]->departure_planned));
        $this->assertTrue($checkin->arrival->eq($stopovers[2]->arrival_planned));

        $this->putJson($uri, $this->payload($checkin, ['destinationStopoverId' => $stopovers[3]->uuid]))->assertOk();

        $checkin->refresh();
        $this->assertSame($stopovers[1]->id, $checkin->origin_stopover_id);
        $this->assertSame($stopovers[3]->id, $checkin->destination_stopover_id);
    }

    public function test_status_update_rejects_invalid_stopovers(): void
    {
        $user = User::factory()->create();
        $this->actAsApiUserWithAllScopes($user);
        $checkin = Checkin::factory(['user_id' => $user->id])->create();
        $uri = '/api/v2/statuses/' . $checkin->status->uuid;
        $otherCheckin = Checkin::factory()->create();
        $stopovers = $checkin->trip->stopovers;

        $this->putJson($uri, $this->payload($checkin, ['originStopoverId' => $otherCheckin->originStopover->uuid]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('originStopoverId');

        $this->putJson($uri, $this->payload($checkin, [
            'originStopoverId' => $stopovers[2]->uuid,
            'destinationStopoverId' => $stopovers[1]->uuid,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('destinationStopoverId');

        $this->putJson($uri, $this->payload($checkin, ['originStopoverId' => $stopovers[3]->uuid]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('destinationStopoverId');

        $checkin->refresh();
        $this->assertSame($stopovers[0]->id, $checkin->origin_stopover_id);
        $this->assertSame($stopovers[3]->id, $checkin->destination_stopover_id);
    }

    public function test_status_update_access(): void
    {
        $checkin = Checkin::factory()->create();
        $uri = '/api/v2/statuses/' . $checkin->status->uuid;

        $this->putJson($uri, $this->payload($checkin))->assertUnauthorized();

        $this->actAsApiUserWithAllScopes();
        $this->putJson($uri, ['body' => 'new body'])->assertForbidden();

        $this->actAsApiUserWithAllScopes($checkin->user);
        $this->putJson('/api/v2/statuses/' . $checkin->status_id, $this->payload($checkin))->assertNotFound();

        $checkin->user->assignRole('deactivate-account-usage');
        $this->putJson($uri, $this->payload($checkin))->assertOk();
        $this->putJson($uri, $this->payload($checkin, ['visibility' => StatusVisibility::FOLLOWERS->value]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('visibility');
        $this->putJson($uri, $this->payload($checkin, ['visibility' => StatusVisibility::PRIVATE->value]))->assertOk();
    }

    public function test_status_show(): void
    {
        $checkin = Checkin::factory()->create();
        $status = $checkin->status;
        $status->update([
            'body' => 'hidden text',
            'visibility' => StatusVisibility::PUBLIC->value,
            'hide_body' => true,
            'moderation_notes' => 'note',
        ]);
        $uri = '/api/v2/statuses/' . $status->uuid;

        $this->getJson($uri)
            ->assertOk()
            ->assertJsonMissingPath('disclaimer')
            ->assertJsonPath('data.id', $status->uuid)
            ->assertJsonPath('data.body', null)
            ->assertJsonPath('data.likes.liked', false)
            ->assertJsonPath('data.moderation', null)
            ->assertJsonPath('data.origin.station.identifiers', null);

        $this->actAsApiUserWithAllScopes($checkin->user);
        $this->getJson($uri . '?withIdentifiers=1')
            ->assertOk()
            ->assertJsonPath('data.body', ['text' => 'hidden text', 'mentions' => []])
            ->assertJsonPath('data.moderation.notes', 'note')
            ->assertJsonIsArray('data.origin.station.identifiers');
        $this->getJson('/api/v2/statuses/' . $status->id)->assertNotFound();

        $status->update(['visibility' => StatusVisibility::PRIVATE->value]);
        $this->actAsApiUserWithAllScopes();
        $this->getJson($uri)->assertForbidden();
    }

    private function payload(Checkin $checkin, array $overrides = []): array
    {
        $checkin = $checkin->fresh();

        return [
            'body' => 'Hello world',
            'business' => $checkin->status->business->value,
            'visibility' => $checkin->status->visibility->value,
            'eventId' => $checkin->status->event?->uuid,
            'originStopoverId' => $checkin->originStopover->uuid,
            'destinationStopoverId' => $checkin->destinationStopover->uuid,
            'manualDeparture' => $checkin->manual_departure?->toIso8601String(),
            'manualArrival' => $checkin->manual_arrival?->toIso8601String(),
            ...$overrides,
        ];
    }
}
