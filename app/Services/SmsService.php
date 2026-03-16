<?php

namespace App\Services;

use App\Jobs\SendSmsJob;
use App\Models\SmsLog;
use App\Models\Ticket;

class SmsService
{
    /**
     * Queue an SMS message for a ticket, tracking it in sms_logs.
     */
    public function send(Ticket $ticket, string $phone, string $message): SmsLog
    {
        $log = SmsLog::create([
            'ticket_id' => $ticket->id,
            'phone' => $phone,
            'message' => $message,
            'status' => 'queued',
        ]);

        SendSmsJob::dispatch($log->id);

        return $log;
    }
}
