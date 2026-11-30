<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Hotel clients
    |--------------------------------------------------------------------------
    |
    | Which game clients the hotel serves. The badge page only maintains
    | external texts for enabled clients, and the flash paths tell it where
    | client assets live below the public directory.
    |
    */

    'client' => [

        'nitro' => [
            'enabled' => env('CLIENT_NITRO_ENABLED', true),
        ],

        'flash' => [
            'enabled' => env('CLIENT_FLASH_ENABLED', false),

            // Path to the flash client's files, relative to the public directory.
            'relative_files_path' => env('CLIENT_FLASH_FILES_PATH', 'client/flash'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Olympus client
    |--------------------------------------------------------------------------
    |
    | Where housekeeping keeps the Olympus client settings. The hotel merges
    | the overrides file into the client's ui-config on every start, and the
    | live ui-config is updated on save so players get changes on reload.
    |
    */

    'olympus' => [
        'client_overrides' => env('OLYMPUS_CLIENT_OVERRIDES'),
        'client_ui_config' => env('OLYMPUS_CLIENT_UI_CONFIG'),
    ],

];
