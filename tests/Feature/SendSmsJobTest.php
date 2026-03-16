<?php

use App\Contracts\SmsDriverInterface;
use App\Jobs\SendSmsJob;
use App\Models\SmsLog;
use App\Sms\SmsResult;

test('job updates SmsLog to sent with sent_at on success', function () {
    $log = SmsLog::factory()->create([
        'status' => 'queued',
        'sent_at' => null,
    ]);

    app()->bind(SmsDriverInterface::class, function () {
        return new class implements SmsDriverInterface
        {
            public function send(string $phone, string $message): SmsResult
            {
                return new SmsResult(success: true);
            }
        };
    });

    $job = new SendSmsJob($log->id);
    $job->handle(app(SmsDriverInterface::class));

    $log->refresh();

    expect($log->status)->toBe('sent')
        ->and($log->sent_at)->not->toBeNull();
});

test('job throws RuntimeException when driver returns failure', function () {
    $log = SmsLog::factory()->create([
        'status' => 'queued',
    ]);

    app()->bind(SmsDriverInterface::class, function () {
        return new class implements SmsDriverInterface
        {
            public function send(string $phone, string $message): SmsResult
            {
                return new SmsResult(success: false, errorMessage: 'API error');
            }
        };
    });

    $job = new SendSmsJob($log->id);

    expect(fn () => $job->handle(app(SmsDriverInterface::class)))
        ->toThrow(\RuntimeException::class, 'API error');
});

test('job failed method updates SmsLog to failed with error message', function () {
    $log = SmsLog::factory()->create([
        'status' => 'queued',
    ]);

    $job = new SendSmsJob($log->id);
    $job->failed(new \RuntimeException('Connection timeout'));

    $log->refresh();

    expect($log->status)->toBe('failed')
        ->and($log->error_message)->toBe('Connection timeout');
});
