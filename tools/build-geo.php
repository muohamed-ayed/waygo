<?php
/**
 * Rebuilds the road overlay from the verified New Valley file.
 *
 * public/geo/roads.json is the line layer every map draws at region zoom. It used to hold three
 * hand-drawn lines; it now holds the 41 road segments of the research file, each one an OSRM
 * driving route over the real OpenStreetMap network (~100 m simplified).
 *
 * Run after replacing database/data/newvalley-geodata.json:
 *   php tools/build-geo.php
 */

$root = dirname(__DIR__);
$src = $root . '/database/data/newvalley-geodata.json';
$out = $root . '/public/geo/roads.json';

if (! is_file($src)) {
    fwrite(STDERR, "missing source: database/data/newvalley-geodata.json\n");
    exit(1);
}

$data = json_decode((string) file_get_contents($src), true) ?: [];
$features = [];

foreach (($data['roads'] ?? []) as $road) {
    $coords = $road['geometry'] ?? [];
    if (count($coords) < 2) {
        continue;
    }
    $features[] = [
        'type' => 'Feature',
        'properties' => [
            'id' => $road['id'] ?? null,
            'name_ar' => $road['name_ar'] ?? '',
            'name_en' => $road['name_en'] ?? '',
            'from' => $road['from'] ?? '',
            'to' => $road['to'] ?? '',
            'km' => $road['km'] ?? null,
        ],
        'geometry' => ['type' => 'LineString', 'coordinates' => $coords],
    ];
}

$collection = [
    'type' => 'FeatureCollection',
    'attribution' => 'Roads: OSRM driving routes over OpenStreetMap (ODbL), simplified to about 100 m. Checked 2026-12-05.',
    'features' => $features,
];

file_put_contents($out, json_encode($collection, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo 'roads written: ' . count($features) . ' segments, ' . round(strlen((string) json_encode($collection)) / 1024) . " KB\n";
