<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Region lists are read from the laravolt/indonesia tables once and then
    | served from this cache store. `store` null uses the default store.
    | `ttl` is in seconds; null keeps the lists until you run
    | `php artisan filament-wilayah:clear-cache`.
    |
    */

    'cache' => [
        'store' => env('FILAMENT_WILAYAH_CACHE_STORE'),
        'ttl' => env('FILAMENT_WILAYAH_CACHE_TTL'),
    ],

];
