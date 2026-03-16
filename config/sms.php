<?php

return [
    /*
    |--------------------------------------------------------------------------
    | SMS Driver
    |--------------------------------------------------------------------------
    |
    | This option controls the SMS driver used to send messages. The "log"
    | driver simply logs messages to the application log. Swap to a real
    | provider driver (e.g., "semaphore") when ready for production.
    |
    | Supported: "log", "semaphore"
    |
    */

    'driver' => env('SMS_DRIVER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Semaphore SMS Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the Semaphore SMS gateway (https://semaphore.co).
    | Set the API key and optional sender name for priority messages.
    |
    */

    'semaphore' => [
        'api_key' => env('SEMAPHORE_API_KEY'),
        'sender_name' => env('SEMAPHORE_SENDER_NAME', 'SEMAPHORE'),
    ],
];
