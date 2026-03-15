<?php

use App\Contracts\SmsDriverInterface;
use App\Models\SmsLog;
use App\Models\Ticket;
use App\Services\SmsService;
use App\Sms\LogSmsDriver;
use App\Sms\SmsResult;
use Illuminate\Support\Facades\Log;

test('send() creates SmsLog with status sent on success', function () {
    $ticket = Ticket::factory()->create();
    $service = app(SmsService::class);

    $result = $service->send($ticket, '09171234567', 'Your ticket status has changed.');

    $log = SmsLog::where('ticket_id', $ticket->id)->first();

    expect($log)->not->toBeNull()
        ->and($log->status)->toBe('sent')
        ->and($log->phone)->toBe('09171234567')
        ->and($log->message)->toBe('Your ticket status has changed.');
});

test('send() sets sent_at timestamp on successful send', function () {
    $ticket = Ticket::factory()->create();
    $service = app(SmsService::class);

    $service->send($ticket, '09171234567', 'Test message');

    $log = SmsLog::where('ticket_id', $ticket->id)->first();

    expect($log->sent_at)->not->toBeNull();
});

test('send() returns SmsResult with success true', function () {
    $ticket = Ticket::factory()->create();
    $service = app(SmsService::class);

    $result = $service->send($ticket, '09171234567', 'Test message');

    expect($result)->toBeInstanceOf(SmsResult::class)
        ->and($result->success)->toBeTrue()
        ->and($result->errorMessage)->toBeNull();
});

test('send() creates SmsLog with status failed when driver fails', function () {
    app()->bind(SmsDriverInterface::class, function () {
        return new class implements SmsDriverInterface
        {
            public function send(string $phone, string $message): SmsResult
            {
                return new SmsResult(success: false, errorMessage: 'Network timeout');
            }
        };
    });

    $ticket = Ticket::factory()->create();
    $service = app(SmsService::class);

    $result = $service->send($ticket, '09171234567', 'Test message');

    $log = SmsLog::where('ticket_id', $ticket->id)->first();

    expect($log->status)->toBe('failed')
        ->and($log->error_message)->toBe('Network timeout')
        ->and($log->sent_at)->toBeNull()
        ->and($result->success)->toBeFalse();
});

test('send() handles driver exception gracefully', function () {
    app()->bind(SmsDriverInterface::class, function () {
        return new class implements SmsDriverInterface
        {
            public function send(string $phone, string $message): SmsResult
            {
                throw new \RuntimeException('Connection refused');
            }
        };
    });

    $ticket = Ticket::factory()->create();
    $service = app(SmsService::class);

    $result = $service->send($ticket, '09171234567', 'Test message');

    $log = SmsLog::where('ticket_id', $ticket->id)->first();

    expect($log->status)->toBe('failed')
        ->and($log->error_message)->toBe('Connection refused')
        ->and($result->success)->toBeFalse();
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
