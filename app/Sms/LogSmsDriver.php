<?php

namespace App\Sms;

use App\Contracts\SmsDriverInterface;
use Illuminate\Support\Facades\Log;

class LogSmsDriver implements SmsDriverInterface
{
    /**
     * Log the SMS message instead of sending it.
     */
    public function send(string $phone, string $message): SmsResult
    {
        Log::info('SMS sent', [
            'phone' => $phone,
            'message' => $message,
        ]);

        return new SmsResult(success: true);
    }
}
