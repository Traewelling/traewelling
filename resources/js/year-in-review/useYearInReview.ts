import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { getActiveLanguage, trans, transChoice } from 'laravel-vue-i18n';
import { computed, onMounted, onUnmounted, ref, type Ref } from 'vue';
import {
    Api,
    HafasTravelType,
    type OperatorResource,
    type RouteMapEntryResource,
    type StatusResource,
    type TransportResource,
} from '../../types/Api.gen';

gsap.registerPlugin(ScrollTrigger);

const api = new Api({ baseUrl: window.location.origin + '/api' });

type Statistics = Awaited<ReturnType<typeof api.statistics.getStatistics>>['data']['data'];
type Summary = NonNullable<Awaited<ReturnType<typeof api.statistics.getStatisticsOverview>>['data']['data']['summary']>;
type Favorites = Awaited<ReturnType<typeof api.statistics.getStatisticsFavorites>>['data']['data'];
type Records = Awaited<ReturnType<typeof api.statistics.getStatisticsRecords>>['data']['data'];
type Period = { year: number; from: string; until: string; previousFrom: string; previousUntil: string };
type RecordCard = { key: string; label: string; value: string; details: string; url: string };

const contributeLinks = [
    {
        label: 'year-review.contribute-operators',
        url: 'https://github.com/Traewelling/transitous-wikidata-operator-matching',
    },
    { label: 'year-review.contribute-transitous', url: 'https://transitous.org/doc/#adding-a-region' },
    { label: 'year-review.contribute-line-colors', url: 'https://github.com/Traewelling/line-colors' },
    { label: 'year-review.contribute-translate', url: 'https://translate.codeberg.org/engage/trawelling/' },
    { label: 'year-review.contribute-code', url: 'https://github.com/Traewelling/traewelling' },
];

const credits = [
    { name: 'Transitous', url: 'https://transitous.org', description: 'year-review.credits-transitous' },
    { name: 'OpenStreetMap', url: 'https://www.openstreetmap.org', description: 'year-review.credits-openstreetmap' },
    { name: 'Wikidata', url: 'https://www.wikidata.org', description: 'year-review.credits-wikidata' },
    {
        name: 'Codeberg Translate',
        url: 'https://translate.codeberg.org/engage/trawelling/',
        description: 'year-review.credits-translations',
    },
];

export function useYearInReview() {
    const loading = ref(true);
    const error = ref(false);
    const container = ref<HTMLElement | null>(null);
    const minutesSection = ref<HTMLElement | null>(null);
    const isPastHero = ref(false);
    const isLastSection = ref(false);
    const locale = getActiveLanguage().replace('_', '-');
    const associationUrl = locale.startsWith('de') ? 'https://traewelling.org' : 'https://traewelling.org/en/';
    const animatedMinutes = ref(0);

    const year = ref(new Date().getFullYear());
    const reviewedPeriod = ref<Period | null>(null);
    const userName = ref('');
    const statistics = ref<Statistics | null>(null);
    const summary = ref<Summary | null>(null);
    const previousSummary = ref<Summary | null>(null);
    const activeUsers = ref(0);
    const favoritesByCount = ref<Favorites | null>(null);
    const favoritesByDuration = ref<Favorites | null>(null);
    const records = ref<Records | null>(null);
    const routeMapEntries = ref<RouteMapEntryResource[]>([]);

    const formatNumber = (value?: number | null, digits = 0): string =>
        (value ?? 0).toLocaleString(locale, {
            minimumFractionDigits: digits,
            maximumFractionDigits: digits,
        });

    const formatKm = (meters?: number | null): string => formatNumber((meters ?? 0) / 1000);

    const formatHours = (minutes?: number | null): string => formatNumber((minutes ?? 0) / 60);

    const formatTrips = (count?: number | null): string =>
        transChoice('stats.trips', count ?? 0, { count: formatNumber(count) });

    const splitAt = (text: string, placeholder: string): string[] => text.split(`:${placeholder}`);

    const formatDay = (date: string): string => formatDate(`${date}T00:00:00`);

    const formatDate = (dateString?: string | null): string => {
        if (!dateString) return '';
        return new Date(dateString).toLocaleDateString(locale, {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
        });
    };

    const minutesBetween = (from?: string | null, to?: string | null): number | null => {
        if (!from || !to) return null;
        return Math.round((Date.parse(to) - Date.parse(from)) / 60000);
    };

    const calculateSpeed = (trip: TransportResource): number => {
        if (!trip.distance || !trip.duration) return 0;
        return Math.round(trip.distance / 1000 / (trip.duration / 60));
    };

    const calculateDelay = (trip: TransportResource): number => {
        const stop = trip.destination;
        const delay = minutesBetween(
            stop.arrivalPlanned,
            trip.manualArrival || stop.arrivalReal || stop.arrivalPlanned,
        );
        return delay !== null && delay > 0 ? delay : 0;
    };

    const busiest = (keyOf: (date: string) => number): number | null => {
        const totals = new Map<number, number>();
        for (const day of statistics.value?.time ?? []) {
            if (day.date && day.count) {
                const key = keyOf(day.date);
                totals.set(key, (totals.get(key) ?? 0) + day.count);
            }
        }
        let busiestKey: number | null = null;
        let busiestTotal = 0;
        totals.forEach((total, key) => {
            if (total > busiestTotal) {
                busiestKey = key;
                busiestTotal = total;
            }
        });
        return busiestKey;
    };

    const sections = (): HTMLElement[] =>
        Array.from(container.value?.querySelectorAll<HTMLElement>(':scope > section') ?? []);

    const scrollToNext = (): void => {
        const scroller = container.value;
        if (!scroller) return;
        const next = sections().find((section) => section.offsetTop > scroller.scrollTop + 1);
        scroller.scrollTo({
            top: Math.min(next?.offsetTop ?? scroller.scrollHeight, scroller.scrollTop + scroller.clientHeight),
            behavior: 'smooth',
        });
    };

    const toDateString = (date: Date): string =>
        [
            date.getFullYear(),
            String(date.getMonth() + 1).padStart(2, '0'),
            String(date.getDate()).padStart(2, '0'),
        ].join('-');

    const reviewPeriod = (): Period => {
        const today = new Date();
        const year = today.getMonth() < 2 ? today.getFullYear() - 1 : today.getFullYear();
        const until = year === today.getFullYear() ? today : new Date(year, 11, 31);
        const previousUntil = new Date(year - 1, until.getMonth(), until.getDate());
        return {
            year,
            from: `${year}-01-01`,
            until: toDateString(until),
            previousFrom: `${year - 1}-01-01`,
            previousUntil: toDateString(previousUntil),
        };
    };

    const yearStats = computed(() => {
        const current = summary.value;
        const previous = previousSummary.value?.total_checkins ? previousSummary.value : null;
        return [
            {
                key: 'trips',
                value: current?.total_checkins,
                previous: previous?.total_checkins,
                label: transChoice('stats.trips', current?.total_checkins ?? 0, { count: '' })
                    .replace(/^\d+\s*/, '')
                    .trim(),
            },
            {
                key: 'km',
                value: current?.total_distance_km,
                previous: previous?.total_distance_km,
                label: trans('distance.kilometers.short'),
            },
            {
                key: 'hours',
                value: (current?.totalDurationMinutes ?? 0) / 60,
                previous: previous ? (previous.totalDurationMinutes ?? 0) / 60 : undefined,
                label: trans('time.hours'),
            },
            {
                key: 'delay',
                value: current?.totalArrivalDelayMinutes,
                previous: previous?.totalArrivalDelayMinutes,
                label: trans('year-review.delay-minutes'),
            },
        ]
            .filter((stat) => stat.key !== 'delay' || stat.value)
            .map((stat) => {
                const change = stat.previous
                    ? Math.round((((stat.value ?? 0) - stat.previous) * 100) / stat.previous)
                    : null;
                return { ...stat, change, isImprovement: change !== null && change > 0 !== (stat.key === 'delay') };
            });
    });

    const distanceKm = computed(() => summary.value?.total_distance_km ?? 0);
    const durationMinutes = computed(() => summary.value?.totalDurationMinutes ?? 0);
    const travelDaysText = computed(() => {
        const days = Math.floor(durationMinutes.value / 1440);
        return days ? transChoice('year-review.minutes-days', days, { days: formatNumber(days) }) : '';
    });
    const earthCircumference = computed(() => formatNumber(distanceKm.value / 40074, 2));
    const vaticanMultiplier = computed(() => formatNumber(distanceKm.value / 0.4));

    const periodDays = computed(() => {
        if (!reviewedPeriod.value) return 0;
        const { from, until } = reviewedPeriod.value;
        return Math.round((Date.parse(`${until}T00:00:00Z`) - Date.parse(`${from}T00:00:00Z`)) / 86400000) + 1;
    });

    const activeDaysPercent = computed(() =>
        periodDays.value ? Math.round(((summary.value?.active_days ?? 0) * 100) / periodDays.value) : 0,
    );

    const longestStreak = computed(() => {
        const days = (statistics.value?.time ?? [])
            .filter((day) => day.date && day.count)
            .map((day) => Date.parse(`${day.date}T00:00:00Z`) / 86400000)
            .sort((a, b) => a - b);
        let longest = { days: 0, start: 0 };
        let current = 0;
        days.forEach((day, index) => {
            current = index > 0 && day - days[index - 1] === 1 ? current + 1 : 1;
            if (current > longest.days) {
                longest = { days: current, start: day - current + 1 };
            }
        });
        const formatDayMonth = (day: number): string =>
            new Date(day * 86400000).toLocaleDateString(locale, {
                day: '2-digit',
                month: '2-digit',
                timeZone: 'UTC',
            });
        return {
            days: longest.days,
            from: formatDayMonth(longest.start),
            until: formatDayMonth(longest.start + longest.days - 1),
        };
    });

    const busiestMonth = computed(() => {
        const month = busiest((date) => Number(date.slice(5, 7)) - 1);
        return month === null ? null : new Date(2000, month, 1).toLocaleDateString(locale, { month: 'long' });
    });

    const busiestWeekday = computed(() => {
        const weekday = busiest((date) => new Date(`${date}T12:00:00`).getDay());
        return weekday === null ? null : new Date(2000, 0, 2 + weekday).toLocaleDateString(locale, { weekday: 'long' });
    });

    const rhythmTiles = computed(() =>
        [
            {
                key: 'active-days',
                value: formatNumber(summary.value?.active_days),
                label: trans('year-review.active-days', {
                    total: formatNumber(periodDays.value),
                    percent: formatNumber(activeDaysPercent.value),
                }),
                note: null,
            },
            {
                key: 'streak',
                value: formatNumber(longestStreak.value.days),
                label: trans('year-review.streak'),
                note:
                    longestStreak.value.days > 1
                        ? trans('time.from-until', { from: longestStreak.value.from, until: longestStreak.value.until })
                        : null,
            },
            { key: 'month', value: busiestMonth.value, label: trans('year-review.busiest-month'), note: null },
            { key: 'weekday', value: busiestWeekday.value, label: trans('year-review.busiest-weekday'), note: null },
        ].filter((tile) => tile.value),
    );

    const topCategories = computed(() => (statistics.value?.categories ?? []).filter((c) => c.count).slice(0, 5));
    const topCategoryCount = computed(() => Math.max(1, ...topCategories.value.map((category) => category.count ?? 0)));

    const topOperators = computed(() => (favoritesByDuration.value?.operators ?? []).slice(0, 3));
    const topOperatorDuration = computed(() =>
        Math.max(1, ...topOperators.value.map((operator) => operator.durationMinutes ?? 0)),
    );
    const mostTimeText = computed(() => splitAt(trans('year-review.most-time'), 'name'));
    const helloText = computed(() => splitAt(trans('year-review.hello'), 'name'));
    const topLines = computed(() => (favoritesByCount.value?.lines ?? []).slice(0, 3));
    const wikidataIdOf = (operator: OperatorResource): string | undefined =>
        operator.identifiers?.find((identifier) => identifier.type === 'wikidata')?.identifier;

    const topStations = computed(() => (favoritesByCount.value?.stations ?? []).slice(0, 3));
    const topStationCount = computed(() => Math.max(1, ...topStations.value.map((station) => station.count ?? 0)));

    const punctualPercent = computed(() => {
        const withActualTime = summary.value?.totalArrivalsWithActualTime ?? 0;
        if (!withActualTime) return null;
        return Math.round(((summary.value?.totalPunctualArrivals ?? 0) * 100) / withActualTime);
    });

    const tripDetails = (trip: TransportResource): string =>
        [
            trip.lineName,
            `${trip.origin.station?.name} → ${trip.destination.station?.name}`,
            formatDate(trip.origin.departureReal ?? trip.origin.departurePlanned),
        ].join(', ');

    const recordCards = computed<RecordCard[]>(() => {
        const cards: RecordCard[] = [];
        const addCard = (
            key: string,
            label: string,
            status: StatusResource | null | undefined,
            value: (trip: TransportResource) => string,
        ): void => {
            if (status) {
                cards.push({
                    key,
                    label,
                    value: value(status.checkin),
                    details: tripDetails(status.checkin),
                    url: `/status/${status.uuid}`,
                });
            }
        };
        const longest = summary.value?.longest_checkin_by_distance;
        const longestDuration = summary.value?.longest_checkin_by_duration;

        addCard('longest', trans('stats.longest-ride'), longest, (trip) => `${formatKm(trip.distance)} km`);
        if (longestDuration?.id !== longest?.id) {
            addCard(
                'longest-duration',
                trans('stats.longest-checkin-by-duration'),
                longestDuration,
                (trip) => `${formatNumber(trip.duration)} ${trans('time.minutes.short')}`,
            );
        }
        addCard(
            'fastest',
            trans('stats.fastest-ride'),
            records.value?.fastest,
            (trip) => `Ø ${calculateSpeed(trip)} km/h`,
        );
        addCard(
            'slowest',
            trans('stats.slowest-ride'),
            records.value?.slowest,
            (trip) => `Ø ${calculateSpeed(trip)} km/h`,
        );
        return cards;
    });

    const mostDelayedStatus = computed(() => records.value?.mostDelayed ?? null);
    const mostDelayedTrip = computed(() => mostDelayedStatus.value?.checkin ?? null);
    const mostLikedStatuses = computed(() => records.value?.mostLiked ?? []);
    const operatorsWithoutWikidata = computed(() =>
        (favoritesByDuration.value?.operators ?? [])
            .filter((operator) => !operator.wikidataId)
            .slice(0, 3)
            .map((operator) => operator.name),
    );

    const setupAnimations = (): void => {
        ScrollTrigger.defaults({
            scroller: container.value,
            toggleActions: 'play none none reverse',
        });

        sections()
            .slice(1)
            .forEach((section) => {
                gsap.from(section.children, {
                    scrollTrigger: {
                        trigger: section,
                        start: 'top 80%',
                    },
                    opacity: 0,
                    y: 40,
                    duration: 0.8,
                    stagger: 0.2,
                });
            });

        ScrollTrigger.create({
            trigger: minutesSection.value,
            start: 'top center',
            onEnter: () => {
                gsap.to(animatedMinutes, {
                    value: durationMinutes.value,
                    duration: 2,
                    ease: 'power2.out',
                });
            },
        });

        const flagWhenReached = (section: HTMLElement | undefined, flag: Ref<boolean>): void => {
            ScrollTrigger.create({
                trigger: section,
                start: 'top center',
                onEnter: () => {
                    flag.value = true;
                },
                onLeaveBack: () => {
                    flag.value = false;
                },
            });
        };
        flagWhenReached(sections()[1], isPastHero);
        flagWhenReached(sections().pop(), isLastSection);
    };

    const fetchData = async (): Promise<void> => {
        const period = reviewPeriod();
        const range = { from: period.from, until: period.until };
        year.value = period.year;
        reviewedPeriod.value = period;

        try {
            const [
                userResponse,
                statisticsResponse,
                overviewResponse,
                byCountResponse,
                byDurationResponse,
                recordsResponse,
                previousOverviewResponse,
                globalResponse,
                routeMapResponse,
            ] = await Promise.all([
                api.auth.getAuthenticatedUser(),
                api.statistics.getStatistics(range),
                api.statistics.getStatisticsOverview(range),
                api.statistics.getStatisticsFavorites(range),
                api.statistics.getStatisticsFavorites({ ...range, order: 'duration' }),
                api.statistics.getStatisticsRecords(range),
                api.statistics.getStatisticsOverview({ from: period.previousFrom, until: period.previousUntil }),
                api.statistics.getGlobalStatistics(range),
                api.routeMap
                    .getRouteMap({
                        from: period.from,
                        until: `${period.until}T23:59:59`,
                        'travelTypes[]': Object.values(HafasTravelType).filter(
                            (type) => type !== HafasTravelType.Plane,
                        ),
                        includeApproximated: false,
                    })
                    .catch(() => null),
            ]);

            userName.value = userResponse.data.data.displayName;
            statistics.value = statisticsResponse.data.data;
            summary.value = overviewResponse.data.data.summary ?? null;
            favoritesByCount.value = byCountResponse.data.data;
            favoritesByDuration.value = byDurationResponse.data.data;
            records.value = recordsResponse.data.data;
            previousSummary.value = previousOverviewResponse.data.data.summary ?? null;
            activeUsers.value = globalResponse.data.data.activeUsers;
            routeMapEntries.value = routeMapResponse?.data.data ?? [];
            loading.value = false;

            setTimeout(() => {
                setupAnimations();
            }, 100);
        } catch (err) {
            console.error('Error fetching data:', err);
            error.value = true;
            loading.value = false;
        }
    };

    onMounted(() => {
        fetchData();
    });

    onUnmounted(() => {
        ScrollTrigger.getAll().forEach((trigger) => trigger.kill());
    });

    return {
        contributeLinks,
        credits,
        associationUrl,
        loading,
        error,
        container,
        minutesSection,
        isPastHero,
        isLastSection,
        animatedMinutes,
        travelDaysText,
        year,
        reviewedPeriod,
        userName,
        activeUsers,
        summary,
        formatNumber,
        formatHours,
        formatTrips,
        formatDay,
        formatDate,
        calculateDelay,
        scrollToNext,
        helloText,
        yearStats,
        earthCircumference,
        vaticanMultiplier,
        rhythmTiles,
        topCategories,
        topCategoryCount,
        topOperators,
        topOperatorDuration,
        mostTimeText,
        topLines,
        wikidataIdOf,
        topStations,
        topStationCount,
        punctualPercent,
        recordCards,
        mostDelayedStatus,
        mostDelayedTrip,
        mostLikedStatuses,
        operatorsWithoutWikidata,
        routeMapEntries,
    };
}
