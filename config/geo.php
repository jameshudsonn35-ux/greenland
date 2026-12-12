<?php

return [
    // Generated files you can commit (countries/states/manifest). Cities are large; see .gitignore advice.
    'storage_path' => database_path('data/geo'),

    // Raw downloads (not committed; storage/app is git-ignored by default).
    'raw_path' => storage_path('app/geo/raw'),

    /*
     | Each source is a LIST of candidate URLs, tried in order. A ".gz" URL is auto-decompressed.
     | If your first URL returns 404, the next one is tried. You can override any list in .env
     | with a single URL (GEO_URL_COUNTRIES, GEO_URL_STATES, GEO_URL_CITIES, GEO_URL_ENRICH).
     | Verify these against the repository's current README before relying on them.
     */
    'sources' => [
        'countries' => array_filter([
            env('GEO_URL_COUNTRIES'),
            'https://raw.githubusercontent.com/dr5hn/countries-states-cities-database/master/json/countries.json',
            'https://github.com/dr5hn/countries-states-cities-database/releases/latest/download/json-countries.json.gz',
        ]),
        'states' => array_filter([
            env('GEO_URL_STATES'),
            'https://raw.githubusercontent.com/dr5hn/countries-states-cities-database/master/json/states.json',
            'https://github.com/dr5hn/countries-states-cities-database/releases/latest/download/json-states.json.gz',
        ]),
        'cities' => array_filter([
            env('GEO_URL_CITIES'),
            'https://github.com/dr5hn/countries-states-cities-database/releases/latest/download/json-cities.json.gz',
            'https://raw.githubusercontent.com/dr5hn/countries-states-cities-database/master/json/cities.json',
        ]),
        // Extra country metadata (official name, languages, borders, population)
        'enrichment' => array_filter([
            env('GEO_URL_ENRICH'),
            'https://raw.githubusercontent.com/mledoze/countries/master/countries.json',
        ]),
    ],

    // Flag image pattern ({iso2} is replaced, lower-case). Pin a version you have checked.
    'flag_url' => env('GEO_FLAG_URL', 'https://cdn.jsdelivr.net/gh/lipis/flag-icons@7.2.3/flags/4x3/{iso2}.svg'),

    // Which countries get their CITIES seeded: "all" or a comma list such as "NG,US,GB".
    'seed_cities_for' => env('GEO_SEED_CITIES_FOR', 'all'),

    // Shown on your legal/credits page. Confirm against each licence text.
    'attribution' => 'Geographic data: dr5hn/countries-states-cities-database and mledoze/countries '
        . '(Open Database License, ODbL). Flags: lipis/flag-icons (MIT). Review each licence before launch.',
];