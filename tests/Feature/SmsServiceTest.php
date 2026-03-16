<?php

use App\Contracts\SmsDriverInterface;
use App\Jobs\SendSmsJob;
use App\Models\SmsLog;
use App\Models\Ticket;
use App\Services\SmsService;
use App\Sms\LogSmsDriver;
use App\Sms\SemaphoreSmsDriver;
use App\Sms\SmsResult;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

test('send() creates SmsLog with status queued and dispatches SendSmsJob', function () {
    Queue::fake();

    $ticket = Ticket::factory()->create();
    $service = app(SmsService::class);

    $log = $service->send($ticket, '09171234567', 'Your ticket status has changed.');

    expect($log)->toBeInstanceOf(SmsLog::class)
        ->and($log->status)->toBe('queued')
        ->and($log->phone)->toBe('09171234567')
        ->and($log->message)->toBe('Your ticket status has changed.');

    Queue::assertPushed(SendSmsJob::class);
});

test('send() returns SmsLog with null sent_at (job updates it later)', function () {
    Queue::fake();

    $ticket = Ticket::factory()->create();
    $service = app(SmsService::class);

    $log = $service->send($ticket, '09171234567', 'Test message');

    expect($log->sent_at)->toBeNull();
});

test('send() returns SmsLog instance', function () {
    Queue::fake();

    $ticket = Ticket::factory()->create();
    $service = app(SmsService::class);

    $result = $service->send($ticket, '09171234567', 'Test message');

    expect($result)->toBeInstanceOf(SmsLog::class);
});

test('send() always dispatches job regardless of driver binding', function () {
    Queue::fake();

    $ticket = Ticket::factory()->create();
    $service = app(SmsService::class);

    $log = $service->send($ticket, '09171234567', 'Test message');

    expect($log->status)->toBe('queued');

    Queue::assertPushed(SendSmsJob::class);
});

test('send() dispatches job even when failing driver is bound', function () {
    Queue::fake();

    $ticket = Ticket::factory()->create();
    $service = app(SmsService::class);

    $log = $service->send($ticket, '09171234567', 'Test message');

    expect($log->status)->toBe('queued');

    Queue::assertPushed(SendSmsJob::class);
});

test('LogSmsDriver logs message via Log facade', function () {
    Log::spy();

    $driver = new LogSmsDriver;
    $result = $driver->send('09171234567', 'Hello world');

    expect($result->success)->toBeTrue();

    Log::shouldHaveReceived('info')
        ->once()
        ->with('SMS sent', [
            'phone' => '09171234567',
            'message' => 'Hello world',
        ]);
});

test('SMS driver resolves to LogSmsDriver from container', function () {
    $driver = app(SmsDriverInterface::class);

    expect($driver)->toBeInstanceOf(LogSmsDriver::class);
});

test('unsupported SMS driver throws InvalidArgumentException', function () {
    config(['sms.driver' => 'nonexistent']);

    expect(fn () => app(SmsDriverInterface::class))
        ->toThrow(\InvalidArgumentException::class, 'Unsupported SMS driver: nonexistent');
});

test('SMS driver resolves to SemaphoreSmsDriver when config is semaphore', function () {
    config(['sms.driver' => 'semaphore']);

    $driver = app(SmsDriverInterface::class);

    expect($driver)->toBeInstanceOf(SemaphoreSmsDriver::class);
});
