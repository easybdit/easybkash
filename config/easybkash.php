<?php

return [
    // The default merchant account (read from .env). For several accounts, build a client per account instead:
    // EasyBkash::forAccount(['app_key' => ..., 'app_secret' => ..., 'username' => ..., 'password' => ..., 'sandbox' => true]);
    'sandbox'    => env('BKASH_SANDBOX', true),
    'app_key'    => env('BKASH_APP_KEY'),
    'app_secret' => env('BKASH_APP_SECRET'),
    'username'   => env('BKASH_USERNAME'),
    'password'   => env('BKASH_PASSWORD'),

    // API version segment of the URL. Change only if bKash tells you to.
    'version'    => env('BKASH_VERSION', 'v1.2.0-beta'),

    // Seconds an access token is cached (bKash tokens live 3600 s).
    'token_ttl'  => 3500,

    // HTTP timeout in seconds.
    'timeout'    => 30,

    // The customer is only redirected to HTTPS pages on these domains (and their subdomains).
    'allowed_redirect_hosts' => ['bka.sh', 'bkash.com'],
];
