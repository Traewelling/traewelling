<script setup lang="ts">
import { DateTime } from 'luxon';
import { GeoJSONFeature } from 'maplibre-gl';
import { computed, onMounted, PropType, ref } from 'vue';
import {
    Api,
    EventResource,
    LivePointDto,
    MapProvider,
    StatusResource,
    StopoverResource,
} from '../../../types/Api.gen';
import { useUserStore } from '../../stores/user';
import EventMarker from './EventMarker.vue';
import GenericMap from './GenericMap.vue';

const props = defineProps({
    statuses: {
        type: Array as PropType<StatusResource[]>,
        required: false,
        default: () => [],
    },
    stopovers: {
        type: Array as PropType<StopoverResource[]>,
        required: false,
        default: () => [],
    },
});

const api = new Api({ baseUrl: window.location.origin + '/api' });
const userStore = useUserStore();

const lineColor = ref<string>('#c72730');
const polylines = ref<GeoJSONFeature[]>([]);
const livePositions = ref<LivePointDto[]>([]);
const events = ref<EventResource[]>([]);
const mapProvider = computed<MapProvider>(() => userStore.user?.mapProvider ?? MapProvider.OpenFreeMap);

const stopMarkers = computed(() => {
    const checkin = props.statuses[0]?.checkin;
    if (!checkin) {
        return [];
    }
    const originIndex = props.stopovers.findIndex((stopover) => stopover.id === checkin.origin.id);
    const destinationIndex = props.stopovers.findIndex((stopover) => stopover.id === checkin.destination.id);
    if (originIndex < 0 || destinationIndex <= originIndex) {
        return [];
    }

    return props.stopovers
        .slice(originIndex + 1, destinationIndex)
        .filter((stopover) => !stopover.cancelled)
        .map((stopover) => ({
            id: `stopover-${stopover.id}`,
            lat: stopover.latitude ?? stopover.station.latitude,
            lng: stopover.longitude ?? stopover.station.longitude,
            title: stopover.station.name,
        }));
});

const journeyMarkers = computed(() => {
    const coordinates = polylines.value.flatMap((feature) =>
        feature.geometry.type === 'LineString' ? feature.geometry.coordinates : [],
    );
    if (coordinates.length < 2) {
        return [];
    }
    const [originLng, originLat] = coordinates[0];
    const [destinationLng, destinationLat] = coordinates[coordinates.length - 1];
    const checkin = props.statuses[0].checkin;

    return [
        { id: 'origin', lat: originLat, lng: originLng, color: '#16a34a', title: checkin.origin.station.name },
        {
            id: 'destination',
            lat: destinationLat,
            lng: destinationLng,
            color: '#dc2626',
            title: checkin.destination.station.name,
        },
    ];
});

if (props.statuses.length === 1) {
    lineColor.value = props.statuses[0].checkin.routeColor ? '#' + props.statuses[0].checkin.routeColor : '#c72730';
    api.polyline
        .getPolylines(props.statuses.map((s) => s.id.toString()).join(','))
        .then((response) => {
            for (const feature of response.data.data?.features || []) {
                polylines.value.push(feature as GeoJSONFeature);
            }
        })
        .catch((error) => {
            console.error('Error fetching polylines:', error);
        });
}

function filterActiveStatuses() {
    return props.statuses.filter((s) => {
        const arrival =
            s.checkin.manualArrival ??
            s.checkin.destination.arrivalReal ??
            s.checkin.destination.arrivalPlanned ??
            s.checkin.destination.departureReal ??
            s.checkin.destination.departurePlanned;
        if (arrival) {
            return DateTime.fromISO(arrival) > DateTime.now();
        }
    });
}

function fetchPositions() {
    const activeStatusIds = filterActiveStatuses().map((s) => s.id.toString());
    if (activeStatusIds.length === 0) {
        livePositions.value = [];
        return;
    }
    api.positions
        .getLivePositionsForStatuses(activeStatusIds.join(','))
        .then((response) => {
            livePositions.value = response.data.data || [];
        })
        .catch((error) => {
            console.error('Error fetching live positions:', error);
        });
}

function fetchEvents() {
    api.events
        .getEvents()
        .then((response) => {
            events.value = response.data.data || [];
        })
        .catch((error) => {
            console.error('Error fetching events:', error);
        });
}

onMounted(() => {
    fetchPositions();
    fetchEvents();
    const interval = setInterval(() => {
        fetchPositions();
    }, 30000); // Refresh every 30 seconds

    // Clear the interval when the component is unmounted
    return () => clearInterval(interval);
});
</script>

<template>
    <GenericMap
        v-if="polylines.length || livePositions.length"
        :poly-lines="polylines"
        :line-color="lineColor"
        :live-positions="livePositions"
        :preview-markers="journeyMarkers"
        :stop-markers="stopMarkers"
        :map-provider="mapProvider"
        :cooperative-gestures="false"
    >
        <EventMarker v-for="trwlEvent in events" :key="trwlEvent.id" :event="trwlEvent" />
    </GenericMap>
</template>
