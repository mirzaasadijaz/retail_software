<?php

return [

    /*
    | Symbol printed in front of every monetary amount.
    */
    'currency' => env('RETAIL_CURRENCY', 'Rs.'),

    /*
    | Products with this many units or fewer (but more than zero) are "low stock".
    */
    'low_stock_threshold' => (int) env('RETAIL_LOW_STOCK_THRESHOLD', 10),

    /*
    | Upper limits. Together they guarantee that quantity x price always fits
    | the products.net_total column (decimal 15,2).
    */
    'max_quantity' => 1_000_000,
    'max_price' => 9_999_999.99,

    /*
    | Demo data. The seeder refuses to run in production unless this is enabled,
    | and never runs against a database that already holds users or products.
    */
    'demo' => [
        'enabled' => (bool) env('DEMO_MODE', false),
        'password' => env('DEMO_PASSWORD', 'password'),
    ],

];
