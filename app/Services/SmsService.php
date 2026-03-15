<?php

namespace App\Services;

use App\Contracts\SmsDriverInterface;
use App\Models\SmsLog;
use App\Models\Ticket;
use App\Sms\SmsResult;

class SmsService
{
    public function __construct(
        protected SmsDriverInterface $driver,
    ) {}

    /**
     * Send an SMS message for a ticket, tracking the send in sms_logs.
     */
    public function send(Ticket $ticket, string $phone, string $message): SmsResult
    {
        $log = SmsLog::create([
            'ticket_id' => $ticket->id,
            'phone' => $phone,
            'message' => $message,
            'status' => 'queued',
        ]);

        try {
            $result = $this->driver->send($phone, $message);

            if ($result->success) {
                $log->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
            } else {
                $log->update([
                    'status' => 'failed',
                    'error_message' => $result->errorMessage,
                ]);
            }

            return $result;
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            return new SmsResult(success: false, errorMessage: $e->getMessage());
        }
    }
}
