<?php

namespace App\Sms;

use App\Contracts\SmsDriverInterface;
use Illuminate\Support\Facades\Http;

class SemaphoreSmsDriver implements SmsDriverInterface
{
    /**
     * Send an SMS message via the Semaphore Priority API.
     */
    public function send(string $phone, string $message): SmsResult
    {
        $response = Http::asForm()->post('https://api.semaphore.co/api/v4/priority', [
            'apikey' => config('sms.semaphore.api_key'),
            'number' => $phone,
            'message' => $message,
            'sendername' => config('sms.semaphore.sender_name') ?? 'SEMAPHORE',
        ]);

        if ($response->failed()) {
            return new SmsResult(
                success: false,
                errorMessage: "Semaphore API error: {$response->status()}",
            );
        }

        return new SmsResult(success: true);
    }
}
