<?php

return [
    'driver' => env('PAYMENT_GATEWAY', 'simulador'), // simulador | ifthenpay | eupago

    'permitir_simulacao' => env('PAYMENT_ALLOW_SIMULATION', env('APP_ENV') !== 'production'),

    'ifthenpay' => [
        'mb_key' => env('IFTHENPAY_MB_KEY'),
        'mbway_key' => env('IFTHENPAY_MBWAY_KEY'),
        'anti_phishing_key' => env('IFTHENPAY_ANTIPHISHING_KEY'),
    ],

    'eupago' => [
        'api_key' => env('EUPAGO_API_KEY'),
        'channel' => env('EUPAGO_CHANNEL', 'api'),
    ],
];