<script setup lang="ts">
import { MglGeoJsonSource, MglLineLayer, MglMap } from '@indoorequal/vue-maplibre-gl';
import type { Feature, LineString } from 'geojson';
import { DataDrivenPropertyValueSpecification, LngLatBounds } from 'maplibre-gl';
import { computed } from 'vue';
import { decodePolyline } from '../../../tailwind-app/helpers/polyline';
import { RouteMapEntryResource } from '../../../types/Api.gen';
import { buildTransitBasemapStyle } from './transitBasemapStyle';

const props = defineProps<{
    entries: RouteMapEntryResource[];
}>();

const mapStyle = buildTransitBasemapStyle('dark');

const brouterAttribution = '&copy; <a href="https://brouter.de" target="_blank">BRouter</a>';

const lineWidth: DataDrivenPropertyValueSpecification<number> = [
    'interpolate',
    ['linear'],
    ['zoom'],
    4,
    2,
    8,
    3,
    12,
    4.5,
];
const casingWidth: DataDrivenPropertyValueSpecification<number> = [
    'interpolate',
    ['linear'],
    ['zoom'],
    4,
    4,
    8,
    5,
    12,
    7,
];

const features = computed<Feature<LineString>[]>(() =>
    props.entries
        .map((entry) => decodePolyline(entry.polyline, entry.polylinePrecision))
        .filter((coordinates) => coordinates.length > 1)
        .map((coordinates) => ({ type: 'Feature', geometry: { type: 'LineString', coordinates }, properties: {} })),
);

const bounds = computed(() => {
    const bounds = new LngLatBounds();
    features.value.forEach((feature) =>
        feature.geometry.coordinates.forEach(([lng, lat]) => bounds.extend([lng, lat])),
    );
    return bounds;
});
</script>

<template>
    <mgl-map
        :map-style="mapStyle"
        :bounds="bounds"
        :fit-bounds-options="{ padding: 24, animate: false }"
        :interactive="false"
        height="100%"
        :attribution-control="{ compact: true }"
    >
        <mgl-geo-json-source
            source-id="year-in-review-routes"
            :data="{ type: 'FeatureCollection', features }"
            :attribution="brouterAttribution"
        >
            <mgl-line-layer
                layer-id="year-in-review-routes-casing"
                source-id="year-in-review-routes"
                :layout="{ 'line-cap': 'round', 'line-join': 'round' }"
                :paint="{ 'line-color': '#11141a', 'line-width': casingWidth, 'line-opacity': 0.8 }"
            />
            <mgl-line-layer
                layer-id="year-in-review-routes-line"
                source-id="year-in-review-routes"
                :layout="{ 'line-cap': 'round', 'line-join': 'round' }"
                :paint="{ 'line-color': '#c72730', 'line-width': lineWidth }"
            />
        </mgl-geo-json-source>
    </mgl-map>
</template>
