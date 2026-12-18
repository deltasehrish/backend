<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    // Origins allowed to call the API, as a comma-separated FRONTEND_URL in
    // .env (e.g. "http://localhost:5173,https://app.example.com"). Bearer
    // tokens are sent in a header rather than a cookie, so '*' works too —
    // but pin this to your real frontend origins before going live.
    'allowed_origins' => array_filter(
        array_map('trim', explode(',', (string) env('FRONTEND_URL', '*')))
    ),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    // `Retry-After` is not a CORS-safelisted response header, so without this
    // the throttled endpoints' 429 reaches the app with the wait time stripped
    // and it can only say "try again later" without saying when.
    'exposed_headers' => ['Retry-After'],

    'max_age' => 0,

    'supports_credentials' => false,

];
