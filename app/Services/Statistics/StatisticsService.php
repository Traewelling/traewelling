<?php

declare(strict_types=1);

namespace App\Services\Statistics;

use App\Dto\Internal\GlobalCheckinStats;
use App\Enum\StatisticsOrder;
use App\Models\Event;
use App\Models\Status;
use App\Models\User;
use App\Repositories\StatisticsRepository;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class StatisticsService
{
    public function __construct(private readonly StatisticsRepository $repository) {}

    public function getGlobalStats(?Carbon $from = null, ?Carbon $until = null): GlobalCheckinStats
    {
        if ($from !== null && $until !== null && $from->isAfter($until)) {
            throw new InvalidArgumentException('from cannot be after until');
        }

        return $this->repository->globalStats($from, $until);
    }

    public function getTravelPurposes(User $user, Carbon $from, Carbon $until): Collection
    {
        [$from, $until] = $this->dayBounds($from, $until);

        return $this->repository->travelPurposes($user, $from, $until)
            ->map(static fn ($row) => [
                'name' => $row->reason,
                'count' => $row->count,
                'duration' => $row->duration,
            ]);
    }

    public function getTravelCategories(User $user, Carbon $from, Carbon $until, int $limit = 10): Collection
    {
        [$from, $until] = $this->dayBounds($from, $until);

        return $this->repository->travelCategories($user, $from, $until, $limit)
            ->map(static fn ($row) => [
                'name' => $row->name,
                'count' => $row->count,
                'duration' => $row->duration,
            ]);
    }

    public function getTripOperators(User $user, Carbon $from, Carbon $until, int $limit = 10): Collection
    {
        [$from, $until] = $this->dayBounds($from, $until);

        return $this->repository->tripOperators($user, $from, $until, $limit)
            ->map(static fn ($row) => [
                'name' => $row->name,
                'count' => $row->count,
                'duration' => $row->duration,
            ]);
    }

    public function getDailyTimeline(User $user, Carbon $from, Carbon $until): Collection
    {
        [$from, $until] = $this->dayBounds($from, $until);

        $dateList = collect();
        for ($date = $from->clone(); $date->isBefore($until); $date->addDay()) {
            $entry = collect();
            $entry->date = $date->clone();
            $entry->count = 0;
            $entry->duration = 0;
            $dateList->push($entry);
        }

        foreach ($this->repository->dailyTravelTime($user, $from, $until) as $row) {
            $obj = $dateList->first(fn ($item) => $item->date->isSameDay(Carbon::parse($row->date)));
            if ($obj) {
                $obj->count = (int) $row->count;
                $obj->duration = (int) $row->duration;
            }
        }

        return $dateList->sortBy('date');
    }

    public function getSummary(User $user, Carbon $from, Carbon $until): array
    {
        [$from, $until] = $this->dayBounds($from, $until);

        $aggregate = $this->repository->checkinAggregate($user, $from, $until);

        return [
            'total_checkins' => (int) ($aggregate->total_checkins ?? 0),
            'active_days' => (int) ($aggregate->active_days ?? 0),
            'total_distance_km' => round(($aggregate->total_distance_meters ?? 0) / 1000, 2),
            'mean_distance_km' => round(($aggregate->mean_distance_meters ?? 0) / 1000, 2),
            'totalDurationMinutes' => (int) ($aggregate->total_duration_minutes ?? 0),
            'totalArrivalDelayMinutes' => (int) ($aggregate->total_arrival_delay_minutes ?? 0),
            'totalPunctualArrivals' => (int) ($aggregate->total_punctual_arrivals ?? 0),
            'totalArrivalsWithActualTime' => (int) ($aggregate->total_arrivals_with_actual_time ?? 0),
            'totalOperators' => $this->repository->operatorCount($user, $from, $until),
            'totalOperatorsWithoutWikidata' => $this->repository->operatorWithoutWikidataCount($user, $from, $until),
            'totalLines' => $this->repository->lineCount($user, $from, $until),
            'totalStations' => $this->repository->stationCount($user, $from, $until),
            'totalEvents' => $this->repository->eventCount($user, $from, $until),
            'longest_checkin_by_distance' => $this->repository->longestRideStatusId($user, $from, $until),
            'shortest_checkin_by_distance' => $this->repository->shortestRideStatusId($user, $from, $until),
            'longest_checkin_by_duration' => $this->repository->longestRideByDurationStatusId($user, $from, $until),
            'shortest_checkin_by_duration' => $this->repository->shortestRideByDurationStatusId($user, $from, $until),
        ];
    }

    public function getHistory(User $user): array
    {
        return [
            'yearly' => $this->repository->distanceByYear($user)
                ->map(static fn ($row) => [
                    'period' => (string) $row->period,
                    'period_type' => 'year',
                    'checkin_count' => (int) $row->checkin_count,
                    'distance_km' => round($row->total_distance_meters / 1000, 2),
                ]),
            'monthly' => $this->repository->distanceByMonth($user)
                ->map(static fn ($row) => [
                    'period' => $row->period,
                    'period_type' => 'month',
                    'checkin_count' => (int) $row->checkin_count,
                    'distance_km' => round($row->total_distance_meters / 1000, 2),
                ]),
            'weekly' => $this->repository->distanceByWeek($user)
                ->map(static fn ($row) => [
                    'period' => $row->period,
                    'period_type' => 'week',
                    'checkin_count' => (int) $row->checkin_count,
                    'distance_km' => round($row->total_distance_meters / 1000, 2),
                ]),
        ];
    }

    public function getFavorites(User $user, Carbon $from, Carbon $until, StatisticsOrder $order = StatisticsOrder::Count): array
    {
        [$from, $until] = $this->dayBounds($from, $until);
        $lines = $this->repository->favoriteLines($user, $from, $until, $order);
        $operators = $this->repository->operatorsWithIdentifiers($lines->pluck('operator_id')->filter()->unique()->values()->all());

        return [
            'stations' => $this->repository->favoriteStations($user, $from, $until)
                ->map(static fn ($row) => [
                    'station_id' => (int) $row->station_id,
                    'name' => $row->name,
                    'count' => (int) $row->visit_count,
                ]),
            'lines' => $lines
                ->map(static fn ($row) => [
                    'linename' => $row->linename,
                    'number' => $row->number,
                    'operator' => $operators->get($row->operator_id ?? ''),
                    'count' => (int) $row->count,
                    'distance_km' => round(($row->total_distance_meters ?? 0) / 1000, 2),
                    'durationMinutes' => (int) ($row->total_duration_minutes ?? 0),
                ]),
            'routes' => $this->repository->favoriteRoutes($user, $from, $until, $order)
                ->map(static fn ($row) => [
                    'origin_id' => (int) $row->origin_id,
                    'origin' => $row->origin_name,
                    'destination_id' => (int) $row->destination_id,
                    'destination' => $row->destination_name,
                    'count' => (int) $row->count,
                    'distance_km' => round(($row->total_distance_meters ?? 0) / 1000, 2),
                    'durationMinutes' => (int) ($row->total_duration_minutes ?? 0),
                ]),
            'operators' => $this->repository->favoriteOperators($user, $from, $until, $order)
                ->map(static fn ($row) => [
                    'operatorId' => $row->operator_id,
                    'name' => $row->name,
                    'wikidataId' => $row->wikidata_id,
                    'count' => (int) $row->count,
                    'distanceKm' => round(($row->total_distance_meters ?? 0) / 1000, 2),
                    'durationMinutes' => (int) ($row->total_duration_minutes ?? 0),
                ]),
        ];
    }

    /**
     * @return array{fastest: int|null, slowest: int|null, mostDelayed: int|null, mostLiked: array<int>}
     */
    public function getRecords(User $user, Carbon $from, Carbon $until): array
    {
        [$from, $until] = $this->dayBounds($from, $until);

        return [
            'fastest' => $this->repository->fastestRideStatusId($user, $from, $until),
            'slowest' => $this->repository->slowestRideStatusId($user, $from, $until),
            'mostDelayed' => $this->repository->mostDelayedRideStatusId($user, $from, $until),
            'mostLiked' => $this->repository->mostLikedStatusIds($user, $from, $until)->all(),
        ];
    }

    public function getEvents(User $user, Carbon $from, Carbon $until): Collection
    {
        [$from, $until] = $this->dayBounds($from, $until);

        return $this->repository->events($user, $from, $until)
            ->map(static fn (Event $event): array => [
                'event' => $event,
                'count' => (int) $event->checkin_count,
                'distanceKm' => round(($event->checkin_distance_meters ?? 0) / 1000, 2),
                'durationMinutes' => (int) ($event->checkin_duration_minutes ?? 0),
            ]);
    }

    /**
     * @param  array<int>  $statusIds
     * @return Collection<int, Status> keyed by status id
     */
    public function getStatusesById(array $statusIds): Collection
    {
        return $this->repository->statusesWithResourceRelations($statusIds);
    }

    /** @return array{Carbon, Carbon} */
    private function dayBounds(Carbon $from, Carbon $until): array
    {
        $from = $from->clone()->startOfDay();
        $until = $until->clone()->endOfDay();

        if ($from->isAfter($until)) {
            throw new InvalidArgumentException('from cannot be after until');
        }

        return [$from, $until];
    }
}
