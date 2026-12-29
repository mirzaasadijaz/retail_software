<?php

return [

    /*
    | Proxies allowed to set X-Forwarded-* headers. Leave empty when the app is
    | reached directly. Use "*" only when a platform load balancer (for example
    | Render) is the sole way to reach the container.
    */
    'proxies' => env('TRUSTED_PROXIES'),

];
