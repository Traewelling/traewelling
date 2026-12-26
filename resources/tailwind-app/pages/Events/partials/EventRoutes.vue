<script setup lang="ts">
import { MglGeoJsonSource, MglLineLayer } from '@indoorequal/vue-maplibre-gl';
import type { Feature, LineString } from 'geojson';
import { DataDrivenPropertyValueSpecification } from 'maplibre-gl';

defineProps<{
    routes: Feature<LineString>[];
}>();

const brouterAttribution = '&copy; <a href="https://brouter.de" target="_blank">BRouter</a>';

const lineWidth: DataDrivenPropertyValueSpecification<number> = [
    'interpolate',
    ['linear'],
    ['zoom'],
    4,
    1,
    8,
    2,
    14,
    5,
];
const casingWidth: DataDrivenPropertyValueSpecification<number> = [
    'interpolate',
    ['linear'],
    ['zoom'],
    4,
    2.5,
    8,
    4,
    14,
    8,
];
</script>

<template>
    <mgl-geo-json-source
        source-id="event-routes"
        :data="{ type: 'FeatureCollection', features: routes }"
        :attribution="brouterAttribution"
    >
        <mgl-line-layer
            layer-id="event-routes-casing"
            source-id="event-routes"
            :layout="{ 'line-cap': 'round', 'line-join': 'round' }"
            :paint="{ 'line-color': '#181818', 'line-width': casingWidth, 'line-opacity': 0.45 }"
        />
        <mgl-line-layer
            layer-id="event-routes-line"
            source-id="event-routes"
            :layout="{ 'line-cap': 'round', 'line-join': 'round' }"
            :paint="{ 'line-color': ['get', 'color'], 'line-width': lineWidth }"
        />
    </mgl-geo-json-source>
</template>
