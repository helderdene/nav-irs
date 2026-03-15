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
    | Supported: "log"
    |
    */

    'driver' => env('SMS_DRIVER', 'log'),
];
