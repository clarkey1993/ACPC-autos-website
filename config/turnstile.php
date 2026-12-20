<?php

return [
    'enabled' => env('TURNSTILE_ENABLED', false),
    'site_key' => env('TURNSTILE_SITE_KEY'),
    'secret_key' => env('TURNSTILE_SECRET_KEY'),
    'hostname' => env('TURNSTILE_HOSTNAME', 'acpcautos.com'),
];
