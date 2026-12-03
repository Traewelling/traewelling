<?php

namespace Tests\Feature\APIv1;

use App\Http\Controllers\StatusController as StatusBackend;
use App\Models\Checkin;
use App\Models\Event;
use App\Models\Operator;
use App\Models\OperatorIdentifier;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\ApiTestCase;

class AdvancedStatisticsTest extends ApiTestCase
{
    use RefreshDatabase;

    private function createCheckinForUser(User $user, int $distance = 50000, array $attributes = []): Checkin
    {
        $checkin = Checkin::factory(['user_id' => $user->id, 'distance' => $distance, ...$attributes])->create();
        $checkin->status->update(['user_id' => $user->id]);

        return $checkin;
    }

    private function arriveWithDelay(Checkin $checkin, int $minutes): void
    {
        $destination = $checkin->destinationStopover;
        $destination->update(['arrival_real' => $destination->arrival_planned->clone()->addMinutes($minutes)]);
    }

    public function test_overview_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/statistics/overview');
        $response->assertUnauthorized();
    }

    public function test_overview_returns_summary_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);
        $this->createCheckinForUser($user);

        $response = $this->getJson('/api/v1/statistics/overview');

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                'summary' => [
                    'total_checkins',
                    'active_days',
                    'total_distance_km',
                    'mean_distance_km',
                    'totalDurationMinutes',
                    'totalArrivalDelayMinutes',
                    'totalPunctualArrivals',
                    'totalArrivalsWithActualTime',
                    'totalOperators',
                    'totalOperatorsWithoutWikidata',
                    'totalLines',
                    'totalStations',
                    'totalEvents',
                    'longest_checkin_by_distance',
                    'shortest_checkin_by_distance',
                    'longest_checkin_by_duration',
                    'shortest_checkin_by_duration',
                ],
            ],
        ]);
    }

    public function test_overview_with_no_checkins_returns_zeros(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $response = $this->getJson('/api/v1/statistics/overview');

        $response->assertOk();
        $response->assertJson([
            'data' => [
                'summary' => [
                    'total_checkins' => 0,
                    'active_days' => 0,
                    'total_distance_km' => 0.0,
                ],
            ],
        ]);
        $this->assertNull($response->json('data.summary.longest_checkin_by_distance'));
        $this->assertNull($response->json('data.summary.shortest_checkin_by_distance'));
        $this->assertNull($response->json('data.summary.longest_checkin_by_duration'));
        $this->assertNull($response->json('data.summary.shortest_checkin_by_duration'));
    }

    public function test_overview_duration_fields_return_correct_checkins(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $short = Checkin::factory([
            'user_id' => $user->id,
            'distance' => 10000,
            'departure' => now()->subHour(),
            'arrival' => now(),
        ])->create();
        $short->status->update(['user_id' => $user->id]);

        $long = Checkin::factory([
            'user_id' => $user->id,
            'distance' => 20000,
            'departure' => now()->subHours(5),
            'arrival' => now(),
        ])->create();
        $long->status->update(['user_id' => $user->id]);

        $response = $this->getJson('/api/v1/statistics/overview');

        $response->assertOk();
        $this->assertSame(
            $long->status_id,
            $response->json('data.summary.longest_checkin_by_duration.id'),
        );
        $this->assertSame(
            $short->status_id,
            $response->json('data.summary.shortest_checkin_by_duration.id'),
        );
    }

    public function test_overview_sums_and_counts_the_checkins_of_the_date_range(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);
        $operator = Operator::factory()->create();
        OperatorIdentifier::create(['operator_id' => $operator->id, 'type' => 'wikidata', 'identifier' => 'Q1152076']);

        $checkins = collect([
            $this->checkinOnTrip(Trip::factory()->create(['operator_id' => $operator->id, 'linename' => 'RE 1']), $user),
            $this->checkinOnTrip(Trip::factory()->create(['operator_id' => $operator->id, 'linename' => 'RE 2']), $user),
            $this->checkinOnTrip(Trip::factory()->create(), $user),
        ]);
        foreach ($checkins as $index => $checkin) {
            $checkin->update(['distance' => 10000, 'duration' => 30 * ($index + 1)]);
        }
        $this->arriveWithDelay($checkins[0], 12);
        $this->arriveWithDelay($checkins[1], -3);
        $checkins[2]->destinationStopover->update(['arrival_real' => null]);
        $checkins[0]->status->update(['event_id' => Event::factory()->create()->id]);

        $response = $this->getJson('/api/v1/statistics/overview');

        $response->assertOk();
        $response->assertJson([
            'data' => [
                'summary' => [
                    'total_checkins' => 3,
                    'totalDurationMinutes' => 180,
                    'totalArrivalDelayMinutes' => 12,
                    'totalPunctualArrivals' => 1,
                    'totalArrivalsWithActualTime' => 2,
                    'totalOperators' => 2,
                    'totalOperatorsWithoutWikidata' => 1,
                    'totalLines' => 3,
                    'totalStations' => $checkins
                        ->flatMap(static fn (Checkin $checkin) => [
                            $checkin->originStopover->train_station_id,
                            $checkin->destinationStopover->train_station_id,
                        ])
                        ->unique()
                        ->count(),
                    'totalEvents' => 1,
                ],
            ],
        ]);
    }

    public function test_overview_is_recalculated_after_a_checkin_changed(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);
        $checkin = $this->createCheckinForUser($user);

        $this->getJson('/api/v1/statistics/overview')->assertJsonPath('data.summary.totalArrivalDelayMinutes', 0);
        $checkin->update(['manual_arrival' => $checkin->destinationStopover->arrival_planned->clone()->addMinutes(10)]);

        $this->getJson('/api/v1/statistics/overview')->assertJsonPath('data.summary.totalArrivalDelayMinutes', 10);
    }

    public function test_overview_counts_only_own_checkins(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Passport::actingAs($user, ['*']);
        $this->createCheckinForUser($user);
        $this->createCheckinForUser($user);
        $this->createCheckinForUser($other);

        $response = $this->getJson('/api/v1/statistics/overview');

        $response->assertOk();
        $this->assertSame(2, $response->json('data.summary.total_checkins'));
    }

    public function test_overview_accepts_date_range_params(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $response = $this->getJson('/api/v1/statistics/overview?from=2024-01-01&until=2024-12-31');

        $response->assertOk();
        $response->assertJsonStructure(['data' => ['summary']]);
    }

    public function test_overview_rejects_invalid_date_range(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $response = $this->getJson('/api/v1/statistics/overview?from=2024-12-31&until=2024-01-01');

        $response->assertStatus(422);
    }

    public function test_global_statistics_count_the_active_users_of_the_date_range(): void
    {
        Passport::actingAs(User::factory()->create(), ['*']);
        $this->createCheckinForUser(User::factory()->create(), attributes: ['departure' => '2024-06-01T10:00:00Z', 'arrival' => '2024-06-01T11:00:00Z']);
        $this->createCheckinForUser(User::factory()->create(), attributes: ['departure' => '2024-12-31T20:00:00Z', 'arrival' => '2024-12-31T21:00:00Z']);
        $this->createCheckinForUser(User::factory()->create(), attributes: ['departure' => '2023-06-01T10:00:00Z', 'arrival' => '2023-06-01T11:00:00Z']);

        $this->getJson('/api/v1/statistics/global?from=2024-01-01&until=2024-12-31')
            ->assertOk()
            ->assertJsonPath('data.activeUsers', 2);
        $this->getJson('/api/v1/statistics/global')->assertOk()->assertJsonPath('data.activeUsers', 0);
        $this->getJson('/api/v1/statistics/global?from=2024-12-31&until=2024-01-01')->assertStatus(422);
        $this->getJson('/api/v1/statistics/global?from=2024-01-01&until=2025-01-01')->assertStatus(422);
        $this->getJson('/api/v1/statistics/global?from=2020-01-01')->assertStatus(422);
    }

    public function test_history_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/statistics/history');
        $response->assertUnauthorized();
    }

    public function test_history_returns_period_breakdown(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);
        $this->createCheckinForUser($user);

        $response = $this->getJson('/api/v1/statistics/history');

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                'yearly',
                'monthly',
                'weekly',
            ],
        ]);
    }

    public function test_history_yearly_entry_has_correct_shape(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);
        $this->createCheckinForUser($user);

        $response = $this->getJson('/api/v1/statistics/history');

        $response->assertOk();
        $yearly = $response->json('data.yearly');
        $this->assertNotEmpty($yearly);
        $this->assertArrayHasKey('period', $yearly[0]);
        $this->assertArrayHasKey('period_type', $yearly[0]);
        $this->assertArrayHasKey('checkin_count', $yearly[0]);
        $this->assertArrayHasKey('distance_km', $yearly[0]);
        $this->assertSame('year', $yearly[0]['period_type']);
    }

    public function test_history_returns_empty_arrays_when_no_checkins(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $response = $this->getJson('/api/v1/statistics/history');

        $response->assertOk();
        $this->assertEmpty($response->json('data.yearly'));
        $this->assertEmpty($response->json('data.monthly'));
        $this->assertEmpty($response->json('data.weekly'));
    }

    public function test_favorites_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/statistics/favorites');
        $response->assertUnauthorized();
    }

    public function test_favorites_returns_stations_lines_routes(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);
        $this->createCheckinForUser($user);

        $response = $this->getJson('/api/v1/statistics/favorites');

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                'stations',
                'lines',
                'routes',
                'operators',
            ],
        ]);
    }

    public function test_favorites_station_entry_has_correct_shape(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);
        $this->createCheckinForUser($user);

        $response = $this->getJson('/api/v1/statistics/favorites');

        $response->assertOk();
        $stations = $response->json('data.stations');
        $this->assertNotEmpty($stations);
        $this->assertArrayHasKey('station_id', $stations[0]);
        $this->assertArrayHasKey('name', $stations[0]);
        $this->assertArrayHasKey('count', $stations[0]);
    }

    public function test_favorites_returns_empty_arrays_when_no_checkins(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $response = $this->getJson('/api/v1/statistics/favorites');

        $response->assertOk();
        $this->assertEmpty($response->json('data.stations'));
        $this->assertEmpty($response->json('data.lines'));
        $this->assertEmpty($response->json('data.routes'));
        $this->assertEmpty($response->json('data.operators'));
    }

    public function test_favorites_accepts_date_range_params(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $response = $this->getJson('/api/v1/statistics/favorites?from=2024-01-01&until=2024-12-31');

        $response->assertOk();
        $response->assertJsonStructure(['data' => ['stations', 'lines', 'routes']]);
    }

    public function test_favorites_only_shows_own_data(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Passport::actingAs($user, ['*']);
        $this->createCheckinForUser($other);

        $response = $this->getJson('/api/v1/statistics/favorites');

        $response->assertOk();
        $this->assertEmpty($response->json('data.stations'));
    }

    public function test_favorites_are_ordered_by_count_distance_or_duration(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);
        $frequent = Operator::factory()->create();
        $longDistance = Operator::factory()->create();
        OperatorIdentifier::create(['operator_id' => $longDistance->id, 'type' => 'wikidata', 'identifier' => 'Q1152076']);

        for ($i = 0; $i < 2; $i++) {
            $trip = Trip::factory()->create(['operator_id' => $frequent->id, 'linename' => 'S 1', 'number' => 'S 1']);
            $this->checkinOnTrip($trip, $user)->update(['distance' => 10000, 'duration' => 15]);
        }
        $trip = Trip::factory()->create(['operator_id' => $longDistance->id, 'linename' => 'ICE 1', 'number' => 'ICE 1']);
        $this->checkinOnTrip($trip, $user)->update(['distance' => 300000, 'duration' => 120]);
        $trip = Trip::factory()->create(['operator_id' => Operator::factory()->create()->id, 'linename' => 'S 1', 'number' => 'S 1']);
        $this->checkinOnTrip($trip, $user)->update(['distance' => 10000, 'duration' => 15]);

        $byCount = $this->getJson('/api/v1/statistics/favorites');
        $byCount->assertOk();
        $this->assertSame($frequent->id, $byCount->json('data.operators.0.operatorId'));
        $this->assertSame(2, $byCount->json('data.operators.0.count'));
        $this->assertNull($byCount->json('data.operators.0.wikidataId'));
        $this->assertCount(3, $byCount->json('data.lines'));
        $this->assertSame('S 1', $byCount->json('data.lines.0.linename'));
        $this->assertSame(2, $byCount->json('data.lines.0.count'));
        $this->assertSame($frequent->id, $byCount->json('data.lines.0.operator.uuid'));

        foreach (['distance', 'duration'] as $order) {
            $response = $this->getJson('/api/v1/statistics/favorites?order=' . $order);
            $response->assertOk();
            $this->assertSame($longDistance->id, $response->json('data.operators.0.operatorId'));
            $this->assertSame(300.0, (float) $response->json('data.operators.0.distanceKm'));
            $this->assertSame(120, $response->json('data.operators.0.durationMinutes'));
            $this->assertSame('Q1152076', $response->json('data.operators.0.wikidataId'));
            $this->assertSame('ICE 1', $response->json('data.lines.0.linename'));
            $this->assertSame('Q1152076', $response->json('data.lines.0.operator.identifiers.0.identifier'));
        }

        $this->getJson('/api/v1/statistics/favorites?order=speed')->assertStatus(422);
    }

    public function test_records_and_events_require_authentication(): void
    {
        $this->getJson('/api/v1/statistics/records')->assertUnauthorized();
        $this->getJson('/api/v1/statistics/events')->assertUnauthorized();
    }

    public function test_records_return_fastest_slowest_most_delayed_and_most_liked_checkins(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);

        $fast = $this->createCheckinForUser($user, 200_000, ['duration' => 120]);
        $medium = $this->createCheckinForUser($user, 100_000, ['duration' => 120]);
        $slow = $this->createCheckinForUser($user, 30_000, ['duration' => 120]);
        $this->createCheckinForUser($user, 500_000, ['duration' => 0]);

        $this->arriveWithDelay($fast, 5);
        $this->arriveWithDelay($medium, 25);

        foreach (User::factory(2)->create() as $likingUser) {
            StatusBackend::createLike($likingUser, $slow->status);
        }
        StatusBackend::createLike(User::factory()->create(), $fast->status);

        $response = $this->getJson('/api/v1/statistics/records');

        $response->assertOk();
        $this->assertSame($fast->status_id, $response->json('data.fastest.id'));
        $this->assertSame($slow->status_id, $response->json('data.slowest.id'));
        $this->assertSame($medium->status_id, $response->json('data.mostDelayed.id'));
        $this->assertSame([$slow->status_id, $fast->status_id], array_column($response->json('data.mostLiked'), 'id'));
    }

    public function test_records_are_empty_without_checkins(): void
    {
        Passport::actingAs(User::factory()->create(), ['*']);

        $response = $this->getJson('/api/v1/statistics/records');

        $response->assertOk();
        $this->assertSame(
            ['fastest' => null, 'slowest' => null, 'mostDelayed' => null, 'mostLiked' => []],
            $response->json('data'),
        );
    }

    public function test_events_lists_the_events_of_own_checkins_in_the_date_range(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['*']);
        $frequent = Event::factory()->create();
        $once = Event::factory()->create();

        foreach ([$frequent, $frequent, $once] as $event) {
            $checkin = $this->checkinOnTrip(Trip::factory()->create(), $user);
            $checkin->update(['distance' => 25000, 'duration' => 30]);
            $checkin->status->update(['event_id' => $event->id]);
        }
        $this->checkinOnTrip(Trip::factory()->create(), User::factory()->create())->status->update(['event_id' => Event::factory()->create()->id]);
        $this->checkinOnTrip(Trip::factory()->create(), $user);

        $response = $this->getJson('/api/v1/statistics/events');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
        $this->assertSame($frequent->id, $response->json('data.0.event.id'));
        $this->assertSame(2, $response->json('data.0.count'));
        $this->assertSame(50.0, (float) $response->json('data.0.distanceKm'));
        $this->assertSame(60, $response->json('data.0.durationMinutes'));
        $this->assertSame($once->id, $response->json('data.1.event.id'));
        $this->assertCount(0, $this->getJson('/api/v1/statistics/events?from=2000-01-01&until=2000-12-31')->json('data'));
    }
}
