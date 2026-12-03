<?php

return [
    // Traefik terminates HTTPS before forwarding requests to the app.
    'proxies' => env('TRUSTED_PROXIES', (in_array(env('APP_ENV'), ['staging', 'production'], true)) ? ('*') : (null)),
];
