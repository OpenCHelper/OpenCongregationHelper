<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Addresses (or CIDR ranges, comma-separated) of the reverse proxies in
    | front of the application, whose `X-Forwarded-For` and
    | `X-Forwarded-Proto` headers are trusted (see `bootstrap/app.php`).
    |
    | Empty (the default) when the application is reached directly, without a
    | proxy. `*` trusts whichever peer sends the request: only a last resort,
    | when the hosting does not tell the address of its proxy, since any
    | client can then choose the IP address and the scheme the application
    | sees (see "Behind a reverse proxy" in the setup guide).
    |
    */

    'proxies' => filled($proxies = env('TRUSTED_PROXIES')) ? $proxies : null,

];
