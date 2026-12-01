<?php

return [
    'eta' => [
        'driver' => env('ETA_DRIVER', 'fake'),
        'base_url' => env('ETA_BASE_URL'),
        'client_id' => env('ETA_CLIENT_ID'),
        'client_secret' => env('ETA_CLIENT_SECRET'),
        'environment' => env('ETA_ENVIRONMENT', 'preproduction'),
        'timeout' => 15,
        'retry' => 3,
    ],

    'whatsapp' => [
        'driver' => env('WHATSAPP_DRIVER', 'fake'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'username' => env('SMS_USERNAME'),
        'password' => env('SMS_PASSWORD'),
        'sender' => env('SMS_SENDER'),
    ],

    'payments' => [
        'driver' => env('PAYMENTS_DRIVER', 'fake'),
        'paymob' => [
            'api_key' => env('PAYMOB_API_KEY'),
            'secret_key' => env('PAYMOB_SECRET_KEY'),
        ],
        'fawry' => [
            'merchant_code' => env('FAWRY_MERCHANT_CODE'),
            'secret_key' => env('FAWRY_SECRET_KEY'),
        ],
    ],
];
