<?php

namespace App\Services;

/**
 * WAYGO base map style for MapLibre GL: OpenStreetMap data from OpenFreeMap vector tiles
 * (free, no API key), coloured in the New Valley palette (palm green, desert sand, date brown, small gold).
 * Data (c) OpenStreetMap contributors, tiles (c) OpenFreeMap, schema (c) OpenMapTiles.
 */
class MapStyle
{
    /** The map style for one theme and language. */
    public static function build(string $theme, string $lang): array
    {
        $sat = $theme === 'sat';
        $dark = $theme !== 'light';
        $c = $dark ? [
            'bg' => '#101d17', 'sand' => '#1f2c20', 'res' => '#1b2c23', 'park' => '#173626', 'wood' => '#143122', 'water' => '#0e3239',
            'casing' => '#08120d', 'minor' => '#44554a', 'sec' => '#5d6d55', 'pri' => '#a08c52', 'mot' => '#d6b660', 'path' => '#33443a',
            'bld' => '#2a3d31', 'bldline' => '#35493b', 'text' => '#eadfc2', 'halo' => '#0b140f', 'road' => '#b7ab89', 'water_text' => '#6fa8a6',
            'bound' => '#6d5f3a', 'air' => '#1d2a22',
        ] : [
            'bg' => '#f3ecda', 'sand' => '#efe4c8', 'res' => '#ece1c8', 'park' => '#d3e2c4', 'wood' => '#c4d9b6', 'water' => '#bcd8d2',
            'casing' => '#d8cba6', 'minor' => '#fffaf0', 'sec' => '#fff4d6', 'pri' => '#f2d98a', 'mot' => '#e6bf5c', 'path' => '#e2d6b6',
            'bld' => '#e2d5b4', 'bldline' => '#d3c39b', 'text' => '#4b3a28', 'halo' => '#f6efdc', 'road' => '#6b5a42', 'water_text' => '#3f7d79',
            'bound' => '#a58d55', 'air' => '#e6dcc0',
        ];
        if ($sat) {
            $c['text'] = '#fff3d2'; $c['halo'] = '#0c1a12'; $c['road'] = '#ffe7ae'; $c['water_text'] = '#bfe6e0'; $c['bound'] = '#e8c97a';
        }
        $name = $lang === 'en' ? ['coalesce', ['get', 'name:en'], ['get', 'name']] : ['coalesce', ['get', 'name:ar'], ['get', 'name']];
        $font = ['Noto Sans Regular'];
        $bold = ['Noto Sans Bold'];
        $hasClass = fn (array $classes) => ['in', ['get', 'class'], ['literal', $classes]];

        $road = function (string $id, array $filter, string $color, array $width, ?string $casing = null) use ($c) {
            $out = [];
            if ($casing) {
                $out[] = ['id' => $id . '_casing', 'type' => 'line', 'source' => 'omt', 'source-layer' => 'transportation', 'filter' => $filter,
                    'layout' => ['line-cap' => 'round', 'line-join' => 'round'], 'paint' => ['line-color' => $casing, 'line-width' => $width['casing']]];
            }
            $out[] = ['id' => $id, 'type' => 'line', 'source' => 'omt', 'source-layer' => 'transportation', 'filter' => $filter,
                'layout' => ['line-cap' => 'round', 'line-join' => 'round'], 'paint' => ['line-color' => $color, 'line-width' => $width['fill']]];

            return $out;
        };
        $w = fn (float $a, float $b, float $z = 1) => ['interpolate', ['exponential', 1.5], ['zoom'], 6, $a * 0.25, 12, $a, 18, $b];

        $layers = [
            ['id' => 'bg', 'type' => 'background', 'paint' => ['background-color' => $c['bg']]],
            ['id' => 'sand', 'type' => 'fill', 'source' => 'omt', 'source-layer' => 'landcover', 'filter' => ['==', ['get', 'class'], 'sand'], 'paint' => ['fill-color' => $c['sand']]],
            ['id' => 'grass', 'type' => 'fill', 'source' => 'omt', 'source-layer' => 'landcover', 'filter' => ['in', ['get', 'class'], ['literal', ['grass', 'farmland']]], 'paint' => ['fill-color' => $c['park'], 'fill-opacity' => 0.85]],
            ['id' => 'wood', 'type' => 'fill', 'source' => 'omt', 'source-layer' => 'landcover', 'filter' => ['==', ['get', 'class'], 'wood'], 'paint' => ['fill-color' => $c['wood']]],
            ['id' => 'landuse_res', 'type' => 'fill', 'source' => 'omt', 'source-layer' => 'landuse', 'filter' => $hasClass(['residential', 'suburb', 'neighbourhood', 'commercial', 'retail', 'industrial']), 'paint' => ['fill-color' => $c['res']]],
            ['id' => 'park', 'type' => 'fill', 'source' => 'omt', 'source-layer' => 'park', 'paint' => ['fill-color' => $c['park']]],
            ['id' => 'water', 'type' => 'fill', 'source' => 'omt', 'source-layer' => 'water', 'paint' => ['fill-color' => $c['water']]],
            ['id' => 'waterway', 'type' => 'line', 'source' => 'omt', 'source-layer' => 'waterway', 'paint' => ['line-color' => $c['water'], 'line-width' => 1.5]],
            ['id' => 'aeroway', 'type' => 'fill', 'source' => 'omt', 'source-layer' => 'aeroway', 'paint' => ['fill-color' => $c['air']]],
            ['id' => 'runway', 'type' => 'line', 'source' => 'omt', 'source-layer' => 'aeroway', 'filter' => ['in', ['get', 'class'], ['literal', ['runway', 'taxiway']]], 'paint' => ['line-color' => $c['minor'], 'line-width' => $w(4, 14)]],
        ];
        $layers = array_merge($layers,
            $road('road_path', ['all', $hasClass(['path', 'pedestrian', 'track'])], $c['path'], ['casing' => 0, 'fill' => $w(0.8, 3)]),
            $road('road_minor', $hasClass(['minor', 'service']), $c['minor'], ['casing' => $w(2.6, 12), 'fill' => $w(1.6, 9)], $c['casing']),
            $road('road_sec', $hasClass(['secondary', 'tertiary']), $c['sec'], ['casing' => $w(3.6, 16), 'fill' => $w(2.4, 12)], $c['casing']),
            $road('road_pri', $hasClass(['primary', 'trunk']), $c['pri'], ['casing' => $w(4.6, 20), 'fill' => $w(3.2, 15)], $c['casing']),
            $road('road_mot', $hasClass(['motorway']), $c['mot'], ['casing' => $w(5, 22), 'fill' => $w(3.6, 16)], $c['casing']),
        );
        $layers[] = ['id' => 'building', 'type' => 'fill', 'source' => 'omt', 'source-layer' => 'building', 'minzoom' => 14,
            'paint' => ['fill-color' => $c['bld'], 'fill-outline-color' => $c['bldline']]];
        $layers[] = ['id' => 'boundary', 'type' => 'line', 'source' => 'omt', 'source-layer' => 'boundary', 'filter' => ['<=', ['get', 'admin_level'], 4],
            'paint' => ['line-color' => $c['bound'], 'line-width' => 1, 'line-dasharray' => [3, 3]]];
        $layers[] = ['id' => 'road_label', 'type' => 'symbol', 'source' => 'omt', 'source-layer' => 'transportation_name', 'minzoom' => 13,
            'layout' => ['symbol-placement' => 'line', 'text-field' => $name, 'text-font' => $font, 'text-size' => 11, 'text-letter-spacing' => 0.02],
            'paint' => ['text-color' => $c['road'], 'text-halo-color' => $c['halo'], 'text-halo-width' => 1.4]];
        $layers[] = ['id' => 'water_label', 'type' => 'symbol', 'source' => 'omt', 'source-layer' => 'water_name', 'minzoom' => 9,
            'layout' => ['text-field' => $name, 'text-font' => $font, 'text-size' => 12],
            'paint' => ['text-color' => $c['water_text'], 'text-halo-color' => $c['halo'], 'text-halo-width' => 1]];
        $layers[] = ['id' => 'poi', 'type' => 'symbol', 'source' => 'omt', 'source-layer' => 'poi', 'minzoom' => 15, 'filter' => ['<=', ['get', 'rank'], 14],
            'layout' => ['text-field' => $name, 'text-font' => $font, 'text-size' => 11, 'text-anchor' => 'top', 'text-offset' => [0, 0.6], 'text-max-width' => 7],
            'paint' => ['text-color' => $c['road'], 'text-halo-color' => $c['halo'], 'text-halo-width' => 1.3]];
        $layers[] = ['id' => 'place_small', 'type' => 'symbol', 'source' => 'omt', 'source-layer' => 'place', 'minzoom' => 9,
            'filter' => $hasClass(['village', 'suburb', 'hamlet', 'neighbourhood', 'quarter', 'isolated_dwelling']),
            'layout' => ['text-field' => $name, 'text-font' => $font, 'text-size' => ['interpolate', ['linear'], ['zoom'], 9, 11, 15, 14], 'text-max-width' => 8],
            'paint' => ['text-color' => $c['text'], 'text-halo-color' => $c['halo'], 'text-halo-width' => 1.6]];
        $layers[] = ['id' => 'place_town', 'type' => 'symbol', 'source' => 'omt', 'source-layer' => 'place', 'minzoom' => 5,
            'filter' => $hasClass(['town', 'city']),
            'layout' => ['text-field' => $name, 'text-font' => $bold, 'text-size' => ['interpolate', ['linear'], ['zoom'], 5, 12, 12, 17], 'text-max-width' => 8],
            'paint' => ['text-color' => $c['text'], 'text-halo-color' => $c['halo'], 'text-halo-width' => 1.8]];
        $layers[] = ['id' => 'place_region', 'type' => 'symbol', 'source' => 'omt', 'source-layer' => 'place', 'maxzoom' => 8,
            'filter' => $hasClass(['state', 'country']),
            'layout' => ['text-field' => $name, 'text-font' => $bold, 'text-size' => 13, 'text-transform' => 'uppercase', 'text-letter-spacing' => 0.1],
            'paint' => ['text-color' => $c['bound'], 'text-halo-color' => $c['halo'], 'text-halo-width' => 1.5]];

        if ($sat) {
            $labels = array_values(array_filter($layers, fn ($l) => $l['type'] === 'symbol'));
            $roads = ['id' => 'sat_roads', 'type' => 'line', 'source' => 'omt', 'source-layer' => 'transportation', 'minzoom' => 8,
                'filter' => ['in', ['get', 'class'], ['literal', ['motorway', 'trunk', 'primary', 'secondary', 'tertiary', 'minor', 'service']]],
                'layout' => ['line-cap' => 'round', 'line-join' => 'round'],
                'paint' => ['line-color' => '#f3dca0', 'line-opacity' => ['interpolate', ['linear'], ['zoom'], 8, 0.35, 15, 0.55],
                    'line-width' => ['interpolate', ['linear'], ['zoom'], 8, 0.6, 14, 1.4, 18, 4]]];
            $layers = array_merge([
                ['id' => 'imagery', 'type' => 'raster', 'source' => 'esri', 'paint' => ['raster-saturation' => -0.12, 'raster-contrast' => 0.06, 'raster-brightness-max' => 0.9, 'raster-hue-rotate' => 6, 'raster-fade-duration' => 250]],
                $roads,
            ], $labels);
            // The label sizes read better a little larger on imagery.
            foreach ($layers as &$l) {
                if (($l['type'] ?? '') === 'symbol' && isset($l['paint']['text-halo-width'])) { $l['paint']['text-halo-width'] = 2; }
            }
            unset($l);
        }

        return [
            'version' => 8,
            'name' => 'WAYGO ' . $theme,
            'glyphs' => 'https://tiles.openfreemap.org/fonts/{fontstack}/{range}.pbf',
            'sources' => ($sat ? ['esri' => ['type' => 'raster', 'tiles' => ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'], 'tileSize' => 256, 'maxzoom' => 19, 'attribution' => 'Imagery &copy; Esri, Maxar, Earthstar Geographics, and the GIS User Community']] : []) + ['omt' => ['type' => 'vector', 'url' => 'https://tiles.openfreemap.org/planet',
                'attribution' => '<a href="https://openfreemap.org" target="_blank" rel="noopener">OpenFreeMap</a> &copy; <a href="https://www.openmaptiles.org/" target="_blank" rel="noopener">OpenMapTiles</a> Data from <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>']],
            'layers' => $layers,
        ];
    }
}
