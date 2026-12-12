<script setup lang="ts">
import { ChevronDown, ChevronUp, Plus, RotateCcw, TriangleAlert } from '@lucide/vue';
import { getActiveLanguage, trans, transChoice } from 'laravel-vue-i18n';
import { DateTime } from 'luxon';
import { Notyf } from 'notyf';
import { computed, inject, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Api, DepartureResource, Station, TravelType } from '../../../types/Api.gen';
import { useUserStore } from '../../../vue/stores/user';
import DepartureEntry from '../../components/Stationboard/DepartureEntry.vue';
import HomeStationToggle from '../../components/Stationboard/HomeStationToggle.vue';
import StationTechnicalDetails from '../../components/Stationboard/StationTechnicalDetails.vue';
import StationSearch from '../../components/StationSearch.vue';
import AppLayout from '../../layouts/AppLayout.vue';

const route = useRoute();
const router = useRouter();
const notyf = inject('notyf') as Notyf;
const userStore = useUserStore();
const api = new Api({ baseUrl: window.location.origin + '/api' });

type DepartureMeta = {
    station?: Station;
    times?: { prev: string; now: string; next: string };
    removedLicenses?: { licenseName?: string }[];
    removedCount?: number;
    availableTravelTypes?: TravelType[];
};

function departuresNow(): DateTime {
    return DateTime.now().setZone('UTC').minus({ minutes: 3 });
}

const departures = ref<DepartureResource[]>([]);
const meta = ref<DepartureMeta>({});
const fetchTime = ref<DateTime>(departuresNow());
const loading = ref(false);
const travelType = ref('');
const radius = ref(0);
const radiusOptions = [0, 200, 500, 1000];

const stationId = computed(() => route.query.stationId as string | undefined);
const stationName = computed(() => (meta.value.station?.name ?? route.query.stationName) as string | undefined);

const hiddenDeparturesCount = computed(() => meta.value.removedCount ?? 0);

const isPastLimit = computed(() => fetchTime.value < DateTime.now().setZone('UTC').minus({ hours: 24 }));

// Guards against the query-sync `router.replace` below re-triggering the
// route watcher, which would otherwise cause a redundant re-fetch loop.
let isSyncingQuery = false;

function syncQuery(): void {
    if (!stationId.value) return;
    const whenIso = fetchTime.value.toISO() ?? '';
    const currentWhen = (route.query.when as string) ?? '';
    const currentTravelType = (route.query.travelType as string) ?? '';
    const currentRadius = Number(route.query.radius ?? 0);
    if (whenIso === currentWhen && travelType.value === currentTravelType && radius.value === currentRadius) return;

    const query: Record<string, string> = {
        stationId: stationId.value,
        when: whenIso,
    };
    if (stationName.value) query.stationName = stationName.value;
    if (travelType.value) query.travelType = travelType.value;
    if (radius.value) query.radius = radius.value.toString();

    isSyncingQuery = true;
    router.replace({ query }).catch(() => {});
}

async function fetchDepartures(time?: string): Promise<void> {
    if (!stationId.value) return;
    if (time) fetchTime.value = DateTime.fromISO(time).setZone('UTC');

    if (isPastLimit.value) {
        notyf.error(trans('stationboard.no-past-data'));
        return;
    }

    loading.value = true;
    try {
        const when = fetchTime.value.toISO() ?? undefined;
        const res = await api.station.getDepartures(stationId.value, {
            when,
            travelType: travelType.value ? (travelType.value as TravelType) : undefined,
            radius: radius.value || undefined,
        });
        departures.value = res.data?.data ?? [];
        meta.value = (res.data?.meta as DepartureMeta) ?? {};
    } catch (e) {
        departures.value = [];
        if (typeof e === 'object' && e !== null && 'status' in e && e.status === 502)
            notyf.error(trans('messages.exception.motis.502'));
        else notyf.error(trans('messages.exception.general'));
    } finally {
        loading.value = false;
        syncQuery();
    }
}

function fetchPrevious(): void {
    const prev = meta.value.times?.prev;
    fetchDepartures(prev ?? fetchTime.value.minus({ minutes: 15 }).toISO() ?? undefined);
}

function fetchNext(): void {
    const next = meta.value.times?.next;
    fetchDepartures(next ?? fetchTime.value.plus({ minutes: 15 }).toISO() ?? undefined);
}

function openLineRun(departure: DepartureResource): void {
    router.push({
        name: 'line-run',
        query: {
            tripId: departure.tripId,
            lineName: departure.line?.name ?? departure.line?.fahrtNr,
            startId: departure.station?.id,
            plannedWhen: departure.plannedWhen,
            direction: departure.direction,
            originName: departure.station?.name,
            product: departure.line?.product ?? undefined,
            mode: departure.line?.mode ?? undefined,
            color: departure.line?.color ?? undefined,
            textColor: departure.line?.textColor ?? undefined,
        },
    });
}

function toLocalInput(value: DateTime): string {
    return value.setZone('local').toFormat("yyyy-MM-dd'T'HH:mm");
}

const fetchTimeLocal = ref<string>(toLocalInput(fetchTime.value));
let fetchTimeDebounce: ReturnType<typeof setTimeout> | null = null;

watch(fetchTime, (value) => {
    const formatted = toLocalInput(value);
    if (formatted !== fetchTimeLocal.value) fetchTimeLocal.value = formatted;
});

function onFetchTimeInput(): void {
    if (fetchTimeDebounce) clearTimeout(fetchTimeDebounce);
    fetchTimeDebounce = setTimeout(() => {
        const parsed = DateTime.fromISO(fetchTimeLocal.value, { zone: 'local' }).toUTC();
        if (parsed.isValid) fetchDepartures(parsed.toISO() ?? undefined);
    }, 500);
}

const now = ref<DateTime>(DateTime.now().setZone('UTC'));
let nowTimer: ReturnType<typeof setInterval> | null = null;

const isTimeOffNow = computed(() => Math.abs(fetchTime.value.diff(now.value, 'minutes').minutes) > 10);

function resetToNow(): void {
    fetchDepartures(departuresNow().toISO() ?? undefined);
}

onBeforeUnmount(() => {
    if (fetchTimeDebounce) clearTimeout(fetchTimeDebounce);
    if (nowTimer) clearInterval(nowTimer);
});

const minDateTimeLocal = computed(() =>
    DateTime.now().setZone('local').minus({ hours: 24 }).toFormat("yyyy-MM-dd'T'HH:mm"),
);

function effectiveDepartureTime(item: DepartureResource): string {
    return item.when ?? item.plannedWhen ?? '';
}

function departureDate(item: DepartureResource): string {
    return DateTime.fromISO(effectiveDepartureTime(item)).toLocal().toISODate() ?? '';
}

function showDateSeparator(index: number): boolean {
    if (index === 0) {
        return departureDate(departures.value[0]) !== fetchTime.value.toLocal().toISODate();
    }
    return departureDate(departures.value[index]) !== departureDate(departures.value[index - 1]);
}

function getDateLabel(item: DepartureResource): string {
    return DateTime.fromISO(effectiveDepartureTime(item)).toLocal().toLocaleString(DateTime.DATE_HUGE);
}

function onTravelTypeChange(): void {
    fetchDepartures();
}

function selectTravelType(value: string): void {
    travelType.value = value;
    fetchDepartures();
}

const travelTypeOptions = computed(() => [
    { value: '', label: trans('stationboard.filter-all') },
    { value: 'express', label: trans('transport_types.express') },
    { value: 'regional', label: trans('transport_types.regional') },
    { value: 'suburban', label: trans('transport_types.suburban') },
    { value: 'bus', label: trans('transport_types.bus') },
    { value: 'tram', label: trans('transport_types.tram') },
    { value: 'subway', label: trans('transport_types.subway') },
    { value: 'ferry', label: trans('transport_types.ferry') },
    { value: 'plane', label: trans('transport_types.plane') },
]);

const selectedTravelTypeLabel = computed(
    () => travelTypeOptions.value.find((opt) => opt.value === travelType.value)?.label ?? travelType.value,
);

const availableTravelTypeOptions = computed(() => {
    const available = meta.value.availableTravelTypes ?? [];
    return travelTypeOptions.value.filter((opt) => opt.value && available.includes(opt.value as TravelType));
});

onMounted(() => {
    if (route.query.when) {
        const parsed = DateTime.fromISO(route.query.when as string).setZone('UTC');
        if (parsed.isValid) fetchTime.value = parsed;
    }
    if (route.query.travelType) {
        travelType.value = route.query.travelType as string;
    }
    radius.value = Number(route.query.radius ?? 0) || 0;

    if (!stationId.value) {
        router.replace({ name: 'dashboard' });
        return;
    }

    fetchDepartures();

    // Keeps the reference for isTimeOffNow current while the page stays open
    nowTimer = setInterval(() => {
        now.value = DateTime.now().setZone('UTC');
    }, 30_000);
});

watch(router.currentRoute, (to) => {
    if (isSyncingQuery) {
        isSyncingQuery = false;
        return;
    }
    if (to.query.stationId !== stationId.value) return;
    if (to.query.when) {
        const parsed = DateTime.fromISO(to.query.when as string).setZone('UTC');
        if (parsed.isValid) fetchTime.value = parsed;
    }
    if (to.query.travelType) {
        travelType.value = to.query.travelType as string;
    }
    radius.value = Number(to.query.radius ?? 0) || 0;
    fetchDepartures();
});
</script>

<template>
    <AppLayout>
        <div class="max-w-2xl mx-auto">
            <div class="flex items-center gap-1 min-w-0 mb-1">
                <h2 class="font-semibold text-lg truncate">
                    {{ stationName ?? '…' }}
                </h2>
                <StationTechnicalDetails v-if="meta.station" :station="meta.station" />
                <HomeStationToggle
                    v-if="userStore.user && meta.station?.uuid"
                    class="ms-auto"
                    :station-uuid="meta.station.uuid"
                    :station-name="meta.station.name"
                />
            </div>
            <StationSearch :small="true" />
            <div class="card bg-base-100 mb-2 md:mb-4">
                <div class="card-body py-3 px-4 gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <!-- Time navigation -->
                        <div class="flex items-center gap-1">
                            <input
                                v-model="fetchTimeLocal"
                                type="datetime-local"
                                class="input input-bordered input-xs text-sm w-auto"
                                :min="minDateTimeLocal"
                                @input="onFetchTimeInput"
                            />
                            <button
                                v-if="isTimeOffNow"
                                class="btn btn-ghost btn-xs text-primary-link"
                                @click="resetToNow"
                            >
                                <RotateCcw class="w-3 h-3" />
                                {{ trans('time.now') }}
                            </button>
                        </div>
                        <!-- Travel type filter -->
                        <select
                            v-model="travelType"
                            class="select select-bordered select-xs max-w-[130px]"
                            @change="onTravelTypeChange"
                        >
                            <option v-for="opt in travelTypeOptions" :key="opt.value" :value="opt.value">
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Hidden licenses info -->
            <div
                v-if="hiddenDeparturesCount > 0"
                class="collapse collapse-arrow bg-base-100 mb-2 md:mb-4 border border-info"
            >
                <input type="checkbox" />
                <div class="collapse-title text-sm flex items-center gap-2 text-info font-medium">
                    <TriangleAlert class="w-4 h-4 flex-shrink-0" />
                    {{ transChoice('stationboard.hidden-departures', hiddenDeparturesCount) }}
                </div>
                <div class="collapse-content text-sm">
                    <p class="mb-2">{{ trans('stationboard.hidden-departures.detail') }}</p>
                    <p class="mb-2">{{ trans('stationboard.hidden-departures.detail2') }}</p>
                    <ul class="list-disc list-inside mb-2">
                        <li v-for="(license, i) in meta.removedLicenses" :key="i">
                            {{ license.licenseName ?? license }}
                        </li>
                    </ul>
                    <p>
                        {{ trans('stationboard.hidden-departures.detail3') }}
                        <a
                            :href="
                                getActiveLanguage().startsWith('de')
                                    ? 'https://help.traewelling.de/features/timetable/licensing/'
                                    : 'https://help.traewelling.de/en/features/timetable/licensing/'
                            "
                            target="_blank"
                            class="link link-info"
                        >
                            help.traewelling.de
                        </a>
                    </p>
                </div>
            </div>

            <!-- Top nav -->
            <div v-if="!loading" class="flex justify-center gap-3 mb-2 md:mb-4">
                <button class="btn btn-ghost btn-sm" :disabled="isPastLimit" @click="fetchPrevious">
                    <ChevronUp class="w-4 h-4" />
                    {{ trans('time.earlier') }}
                </button>
                <button class="btn btn-ghost btn-sm" @click="fetchNext">
                    {{ trans('time.later') }}
                    <ChevronDown class="w-4 h-4" />
                </button>
            </div>

            <!-- Loading skeleton -->
            <template v-if="loading">
                <div class="flex justify-center gap-3 mb-2 md:mb-4">
                    <div class="skeleton h-8 w-32 rounded" />
                    <div class="skeleton h-8 w-32 rounded" />
                </div>
                <div v-for="n in 20" :key="n" class="card bg-base-100 mb-1">
                    <div class="card-body py-2 px-3 flex flex-row items-center gap-3 h-[3.5rem]">
                        <div class="skeleton w-5 h-5 rounded-full flex-shrink-0" />
                        <div class="skeleton h-5 w-16 rounded flex-shrink-0" />
                        <div class="skeleton h-4 flex-1 rounded" />
                        <div class="skeleton h-4 w-10 rounded" />
                    </div>
                </div>
            </template>

            <template v-else>
                <!-- Empty state -->
                <div v-if="!departures.length" class="card bg-base-100">
                    <div v-if="travelType" class="card-body items-center text-center gap-3 py-10">
                        <p class="text-base-content/60 text-sm">
                            {{ trans('stationboard.no-departures-for-filter', { type: selectedTravelTypeLabel }) }}
                        </p>
                        <div v-if="availableTravelTypeOptions.length" class="flex flex-col items-center gap-2">
                            <span class="text-xs text-base-content/70">
                                {{ trans('stationboard.available-travel-types') }}
                            </span>
                            <div class="flex flex-wrap justify-center gap-2">
                                <button
                                    v-for="opt in availableTravelTypeOptions"
                                    :key="opt.value"
                                    class="btn btn-outline btn-xs"
                                    @click="selectTravelType(opt.value)"
                                >
                                    {{ opt.label }}
                                </button>
                            </div>
                        </div>
                        <button class="btn btn-ghost btn-sm text-primary-link" @click="selectTravelType('')">
                            <RotateCcw class="w-4 h-4" />
                            {{ trans('filter.reset') }}
                        </button>
                    </div>
                    <div v-else class="card-body items-center text-center gap-2 py-10">
                        <p class="text-base-content/60 text-sm">{{ trans('stationboard.no-departures') }}</p>
                    </div>
                </div>

                <!-- Departure list -->
                <template v-for="(item, index) in departures" :key="item.tripId + item.plannedWhen">
                    <div
                        v-if="showDateSeparator(index)"
                        class="flex items-center gap-3 my-2"
                        :class="index > 0 ? 'mt-4' : ''"
                    >
                        <div class="flex-1 h-px bg-base-300" />
                        <span class="text-xs font-medium text-base-content/70 shrink-0">
                            {{ getDateLabel(item) }}
                        </span>
                        <div class="flex-1 h-px bg-base-300" />
                    </div>
                    <DepartureEntry :item="item" :station-name="stationName" @click="openLineRun(item)" />
                </template>
            </template>

            <!-- Next / Prev bottom nav -->
            <div v-if="!loading && departures.length" class="flex justify-center gap-3 mt-3">
                <button class="btn btn-ghost btn-sm" :disabled="isPastLimit" @click="fetchPrevious">
                    <ChevronUp class="w-4 h-4" />
                    {{ trans('time.earlier') }}
                </button>
                <button class="btn btn-ghost btn-sm" @click="fetchNext">
                    {{ trans('time.later') }}
                    <ChevronDown class="w-4 h-4" />
                </button>
            </div>

            <div v-if="!loading" class="flex justify-center items-center gap-2 mt-4 text-sm text-base-content/70">
                <label for="stationboard-radius">{{ trans('filter.radius') }}</label>
                <select
                    id="stationboard-radius"
                    v-model.number="radius"
                    class="select select-ghost select-xs w-auto"
                    @change="fetchDepartures()"
                >
                    <option v-for="option in radiusOptions" :key="option" :value="option">
                        {{ option ? `${option} m` : trans('filter.radius.station-only') }}
                    </option>
                </select>
            </div>

            <!-- Manual trip creation -->
            <div v-if="!loading && userStore.user" class="flex flex-col items-center gap-2 mt-4">
                <p class="text-sm text-base-content/70">{{ trans('missing-journey') }}</p>
                <router-link :to="{ name: 'trip-create' }" class="btn btn-outline btn-sm gap-2">
                    <Plus class="w-4 h-4" />
                    {{ trans('create-journey') }}
                </router-link>
            </div>
        </div>
    </AppLayout>
</template>
