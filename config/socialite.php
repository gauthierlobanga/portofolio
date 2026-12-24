<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Socialite Providers Configuration
    |--------------------------------------------------------------------------
    |
    | Configure OAuth providers for social authentication
    |
    */

    'providers' => [
        'google' => [
            'enabled' => false,
            'client_id' => null,
            'client_secret' => null,
            'redirect' => null,
        ],

        'facebook' => [
            'enabled' => false,
            'client_id' => null,
            'client_secret' => null,
            'redirect' => null,
        ],

        'instagram' => [
            'enabled' => false,
            'client_id' => null,
            'client_secret' => null,
            'redirect' => null,
        ],

        'microsoft' => [
            'enabled' => false,
            'client_id' => null,
            'client_secret' => null,
            'redirect' => null,
            'tenant' => env('MICROSOFT_TENANT', 'common'),
        ],

        'github' => [
            'enabled' => false,
            'client_id' => null,
            'client_secret' => null,
            'redirect' => null,
        ],
    ],
];
