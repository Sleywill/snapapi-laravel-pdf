<?php

return [
    /*
    |--------------------------------------------------------------------------
    | SnapAPI Key
    |--------------------------------------------------------------------------
    |
    | Your SnapAPI key from https://snapapi.pics/dashboard
    | Free tier: 200 requests/month. No credit card required.
    |
    */
    'api_key' => env('SNAPAPI_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | SnapAPI Base URL
    |--------------------------------------------------------------------------
    |
    | Override this for self-hosted or staging environments.
    |
    */
    'base_url' => env('SNAPAPI_BASE_URL', 'https://api.snapapi.pics'),

    /*
    |--------------------------------------------------------------------------
    | Timeout
    |--------------------------------------------------------------------------
    |
    | HTTP timeout in seconds for PDF generation requests.
    |
    */
    'timeout' => env('SNAPAPI_TIMEOUT', 60),
];
