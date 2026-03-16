<?php

namespace App\Jobs;

use App\Contracts\SmsDriverInterface;
use App\Models\SmsLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendSmsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public int $smsLogId,
    ) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function handle(SmsDriverInterface $driver): void
    {
        $log = SmsLog::findOrFail($this->smsLogId);

        $result = $driver->send($log->phone, $log->message);

        if ($result->success) {
            $log->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            return;
        }

        throw new \RuntimeException($result->errorMessage ?? 'SMS send failed');
    }

    public function failed(\Throwable $exception): void
    {
        $log = SmsLog::find($this->smsLogId);
        $log?->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
        ]);
    }
}
