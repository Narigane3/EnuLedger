<?php

return [
    /*
    | The catalogue is copied into the local database. The application never calls the external
    | API to answer a user: only the scheduled `catalog:sync` command and the queued image
    | downloads do, and every call goes through the shared rate limiter.
    */
    'source' => [
        'base_url' => env('CATALOG_API_URL', 'https://api.dofusdu.de'),
        'game' => env('CATALOG_GAME', 'dofus3'),
        'language' => env('CATALOG_LANGUAGE', 'fr'),
        // Generic client name: no personal data is ever sent to the API.
        'user_agent' => env('CATALOG_USER_AGENT', 'catalog-sync/1.0'),
        // Seconds. The equipment payload is ~8 MB and the public API is sometimes slow (a 60 s timeout was hit once).
        'timeout' => (int) env('CATALOG_TIMEOUT', 180),
    ],

    // Shared by every process (web, queue, scheduler): a cache store that supports atomic increments.
    'limiter' => [
        'cache_store' => env('CATALOG_LIMITER_CACHE', null),
        'per_second' => (int) env('CATALOG_LIMIT_PER_SECOND', 2),
        'per_minute' => (int) env('CATALOG_LIMIT_PER_MINUTE', 60),
        'per_hour' => (int) env('CATALOG_LIMIT_PER_HOUR', 1000),
        'per_day' => (int) env('CATALOG_LIMIT_PER_DAY', 5000),
        'max_concurrent' => (int) env('CATALOG_MAX_CONCURRENT', 2),
        // Circuit breaker: after this many consecutive failures, no call is made for `open_seconds`.
        'breaker_failures' => 5,
        'breaker_open_seconds' => 300,
    ],

    'images' => [
        'disk' => env('CATALOG_IMAGE_DISK', 'local'),
        'directory' => 'catalog/images',
        'placeholder' => '/images/item-placeholder.svg',
    ],

    // Catalogue item type name (as returned by the API) -> equipment slot slug (slots table).
    // Types absent from this map (companions, tax collector gear...) have no slot.
    'slot_map' => [
        'Chapeau' => 'hat',
        'Cape' => 'cloak',
        'Amulette' => 'amulet',
        'Anneau' => 'ring',
        'Ceinture' => 'belt',
        'Bottes' => 'boots',
        'Bouclier' => 'shield',
        'Épée' => 'weapon', 'Marteau' => 'weapon', 'Bâton' => 'weapon', 'Dague' => 'weapon',
        'Baguette' => 'weapon', 'Arc' => 'weapon', 'Hache' => 'weapon', 'Pelle' => 'weapon',
        'Lance' => 'weapon', 'Faux' => 'weapon', 'Pioche' => 'weapon', 'Arme magique' => 'weapon',
        'Outil' => 'weapon',
        'Familier' => 'pet-mount', 'Dragodinde' => 'pet-mount', 'Muldo' => 'pet-mount',
        'Volkorne' => 'pet-mount', 'Montilier' => 'pet-mount',
        'Dofus' => 'dofus', 'Trophée' => 'dofus', 'Prysmaradite' => 'dofus',
    ],
];
