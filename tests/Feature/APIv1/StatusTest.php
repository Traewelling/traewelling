<?php

namespace Tests\Feature\APIv1;

use App\Enum\Business;
use App\Enum\StatusVisibility;
use App\Models\Checkin;
use App\Models\Event;
use App\Models\Station;
use App\Models\Status;
use App\Models\Stopover;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Laravel\Passport\Passport;
use Tests\ApiTestCase;

class StatusTest extends ApiTestCase
{
    use RefreshDatabase;

    public function test_active_statuses_without_any_status(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $response = $this->get('/api/v1/user/statuses/active');
        $response->assertNoContent();
    }

    public function test_active_statuses_show_statuses_currently_underway(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $departure = Date::now()->subHour();
        $arrival = Date::now()->addHour();

        $checkin = Checkin::factory([
            'user_id' => $user->id,
            'departure' => $departure,
            'arrival' => $arrival,
        ])->create();

        $response = $this->get('/api/v1/user/statuses/active');
        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'body',
                'user' => [
                    'id',
                    'displayName',
                    'username',
                    'profilePicture',
                    'preventIndex',
                ],
                'checkin' => [
                    'trip',
                    'hafasId',
                    'category',
                    'number',
                    'lineName',
                    'origin' => [
                        'id',
                    ],
                    'destination' => [
                        'id',
                    ],

                ],
                // and more...
            ],
        ]);

        $this->assertEquals($checkin->originStopover->id, $response->json('data.checkin.origin.id'));
        $this->assertEquals($checkin->destinationStopover->id, $response->json('data.checkin.destination.id'));
    }

    public function test_status_contains_the_identifiers_of_its_trip(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $checkin = Checkin::factory(['user_id' => $user->id])->create();
        $checkin->trip->update(['feed' => 'de-DELFI', 'route_id' => 'de:nvbw:90T44_:_100']);

        $response = $this->get('/api/v1/status/' . $checkin->status_id);
        $response->assertOk();

        $this->assertNotNull($checkin->trip->uuid);
        $this->assertEquals($checkin->trip->uuid, $response->json('data.checkin.tripUuid'));
        $this->assertSame('de-DELFI', $response->json('data.checkin.feed'));
        $this->assertSame('de:nvbw:90T44_:_100', $response->json('data.checkin.routeId'));
    }

    public function test_active_statuses_dont_show_statuses_from_the_future(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $departure = Date::now()->addHour();
        $arrival = Date::now()->addHours(2);
        $trip = Trip::factory(['departure' => $departure, 'arrival' => $arrival])->create();

        Checkin::factory([
            'user_id' => $user->id,
            'departure' => $trip->departure,
            'arrival' => $trip->arrival,
            'trip_id' => $trip->trip_id,
        ])->create();

        $response = $this->get('/api/v1/user/statuses/active');
        $response->assertNoContent();
    }

    /**
     * A user may correct the arrival by hand when the provider has no or wrong realtime data.
     * That manual time wins over everything else, so the checkin stays active until it is reached.
     *
     * @see https://github.com/Traewelling/traewelling/issues/4940
     */
    public function test_active_status_uses_manual_times_before_realtime_and_planned(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        // according to the provider the journey ended an hour ago, the user says it ends in an hour
        $checkin = Checkin::factory([
            'user_id' => $user->id,
            'departure' => Date::now()->subHours(2),
            'arrival' => Date::now()->subHour(),
            'manual_arrival' => Date::now()->addHour(),
        ])->create();

        $response = $this->get('/api/v1/user/statuses/active');
        $response->assertOk();
        $this->assertEquals($checkin->status_id, $response->json('data.id'));

        $response = $this->get('/api/v1/statuses');
        $response->assertOk();
        $this->assertContains($checkin->status_id, $response->json('data.*.id'));
    }

    public function test_active_status_uses_realtime_before_planned_arrival(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        // the trip is delayed: planned arrival has passed, but the train is still on its way
        $delayedCheckin = Checkin::factory([
            'user_id' => $user->id,
            'departure' => Date::now()->subHours(2),
            'arrival' => Date::now()->subMinutes(10),
        ])->create();
        $delayedCheckin->destinationStopover->update(['arrival_real' => Date::now()->addMinutes(20)]);

        $response = $this->get('/api/v1/user/statuses/active');
        $response->assertOk();
        $this->assertEquals($delayedCheckin->status_id, $response->json('data.id'));

        // the trip was early: it has arrived although the planned arrival is still ahead
        $delayedCheckin->destinationStopover->update(['arrival_real' => Date::now()->subMinutes(10)]);
        $delayedCheckin->update(['arrival' => Date::now()->addMinutes(20)]);

        $this->get('/api/v1/user/statuses/active')->assertNoContent();
    }

    public function test_active_status_ignores_checkins_whose_manual_departure_is_still_ahead(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        Checkin::factory([
            'user_id' => $user->id,
            'departure' => Date::now()->subHours(2),
            'arrival' => Date::now()->addHours(2),
            'manual_departure' => Date::now()->addHour(),
        ])->create();

        $this->get('/api/v1/user/statuses/active')->assertNoContent();
    }

    public function test_status_update(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $status = Status::factory([
            'user_id' => $user->id,
            'body' => 'old body',
            'visibility' => StatusVisibility::PRIVATE->value,
            'business' => Business::PRIVATE->value,
        ])->create();
        Checkin::factory([
            'status_id' => $status->id,
            'user_id' => $user->id,
        ])->create();

        $this->assertEquals('old body', $status->body);
        $this->assertEquals(StatusVisibility::PRIVATE->value, $status->visibility->value);
        $this->assertEquals(Business::PRIVATE->value, $status->business->value);

        $response = $this->put(
            uri: '/api/v1/status/' . $status->id,
            data: [
                'body' => 'new body',
                'visibility' => StatusVisibility::PUBLIC->value,
                'business' => Business::BUSINESS->value,
                'eventId' => Event::factory()->create()->id,
            ],
        );
        $response->assertOk();

        $status->refresh();
        $this->assertEquals('new body', $status->body);
        $this->assertEquals(StatusVisibility::PUBLIC->value, $status->visibility->value);
        $this->assertEquals(Business::BUSINESS->value, $status->business->value);
        $this->assertEquals(1, $status->event_id);

        // Also check, if body & eventId can be set to null
        $response = $this->put(
            uri: '/api/v1/status/' . $status->id,
            data: [
                'body' => null,
                'visibility' => StatusVisibility::PUBLIC->value,
                'business' => Business::BUSINESS->value,
                'eventId' => null,
            ],
        );
        $response->assertOk();

        $status->refresh();
        $this->assertNull($status->body);
        $this->assertNull($status->event_id);

        $event = Event::factory()->create();
        $this->put(
            uri: '/api/v1/status/' . $status->id,
            data: ['visibility' => StatusVisibility::PUBLIC->value, 'eventId' => $event->uuid],
        )->assertOk();
        $this->assertEquals($event->id, $status->refresh()->event_id);

        $this->put(
            uri: '/api/v1/status/' . $status->id,
            data: ['visibility' => StatusVisibility::PUBLIC->value, 'eventId' => '00000000-0000-0000-0000-000000000000'],
        )->assertBadRequest();
    }

    public function test_status_update_with_changed_destination(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $checkin = Checkin::factory(['user_id' => $user->id])->create();

        // Create a new stopover now (factory creates departure 1 hour ago and arrival in 1 hour)
        $newStation = Station::factory()->create();
        $thirdTimestamp = Date::now()->setSecond(0);
        Stopover::factory([
            'trip_id' => $checkin->trip_id,
            'train_station_id' => $newStation->id,
            'arrival_planned' => $thirdTimestamp,
            'arrival_real' => $thirdTimestamp,
            'departure_planned' => $thirdTimestamp,
            'departure_real' => $thirdTimestamp,
        ])->create();

        $this->assertNotEquals($checkin->originStopover->station->id, $newStation->id);
        $this->assertNotEquals($checkin->destinationStopover->station->id, $newStation->id);

        $response = $this->put(
            uri: '/api/v1/status/' . $checkin->status_id,
            data: [
                'visibility' => StatusVisibility::PUBLIC->value,
                'business' => Business::BUSINESS->value,
                'destinationId' => $newStation->id,
                'destinationArrivalPlanned' => $thirdTimestamp->toDateTimeString(),
            ],
        );
        $response->assertOk();

        $checkin = $checkin->fresh();

        $this->assertEquals($checkin->destinationStopover->station->id, $newStation->id);
    }

    public function test_status_update_change_destination_with_ambiguous_stopover(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $arrivalTime = Date::now()->setSecond(0);

        $otherTrip = Trip::factory()->create();
        $checkin = Checkin::factory(['user_id' => $user->id])->create();

        $newStation = Station::factory()->create();

        Stopover::factory([
            'trip_id' => $otherTrip->trip_id,
            'train_station_id' => $newStation->id,
            'arrival_planned' => $arrivalTime,
            'arrival_real' => $arrivalTime,
            'departure_planned' => $arrivalTime,
            'departure_real' => $arrivalTime,
        ])->create();

        // Add a stopover on the checkin's trip at the same station and time
        // (we had a bug where the query in StatusController::update didn't filter by trip_id,
        // so it could pick up the wrong stopover from another trip)
        $correctStopover = Stopover::factory([
            'trip_id' => $checkin->trip_id,
            'train_station_id' => $newStation->id,
            'arrival_planned' => $arrivalTime,
            'arrival_real' => $arrivalTime,
            'departure_planned' => $arrivalTime,
            'departure_real' => $arrivalTime,
        ])->create();

        $this->assertNotEquals($checkin->trip_id, $otherTrip->trip_id);

        // Try to change the destination to the new station.
        $response = $this->put(
            uri: '/api/v1/status/' . $checkin->status_id,
            data: [
                'visibility' => StatusVisibility::PUBLIC->value,
                'business' => Business::BUSINESS->value,
                'destinationId' => $newStation->id,
                'destinationArrivalPlanned' => $arrivalTime->toDateTimeString(),
            ],
        );
        $response->assertOk();

        $checkin->refresh();
        $this->assertEquals($newStation->id, $checkin->destinationStopover->station->id);
        $this->assertEquals($correctStopover->id, $checkin->destination_stopover_id);
    }

    public function test_hidden_body_is_only_visible_to_the_owner(): void
    {
        $checkin = Checkin::factory()->create();
        $checkin->status->update([
            'body' => '#HiddenJourney',
            'visibility' => StatusVisibility::PUBLIC->value,
            'hide_body' => true,
        ]);

        Passport::actingAs(User::factory()->create(), ['*']);
        $this->get('/api/v1/status/' . $checkin->status_id)
            ->assertOk()
            ->assertJsonPath('data.body', '')
            ->assertJsonPath('data.bodyMentions', []);
        $this->get('/api/v1/status?body=%23HiddenJourney')->assertOk()->assertJsonCount(0, 'data');

        Passport::actingAs($checkin->user, ['*']);
        $this->get('/api/v1/status/' . $checkin->status_id)->assertOk()->assertJsonPath('data.body', '#HiddenJourney');
        $this->get('/api/v1/status?body=%23HiddenJourney')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_status_list_endpoint(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $response = $this->get('/api/v1/status');
        $response->assertOk();
        $response->assertJsonCount(0, 'data');
        $response->assertJsonStructure([
            'data' => [],
            'links' => [
                'first',
                'last',
                'prev',
                'next',
            ],
            'meta' => [
                'path',
                'per_page',
                'next_cursor',
                'prev_cursor',
            ],
        ]);

        $checkin = Checkin::factory(['user_id' => $user->id])->create();
        $checkin->status->update([
            'body' => '#MyFirstJourney',
            'visibility' => StatusVisibility::PUBLIC->value,
        ]);

        // generic list without query
        $response = $this->get('/api/v1/status');
        $response->assertOk();
        $response->assertJsonCount(1, 'data');

        // query for #MyFirstJourney
        $response = $this->get('/api/v1/status?body=%23MyFirstJourney');
        $response->assertOk();
        $response->assertJsonCount(1, 'data');

        // query for something else
        $response = $this->get('/api/v1/status?body=somethingelse');
        $response->assertOk();
        $response->assertJsonCount(0, 'data');
    }
}
