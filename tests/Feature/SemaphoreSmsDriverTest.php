<?php

use App\Sms\SemaphoreSmsDriver;
use App\Sms\SmsResult;
use Illuminate\Support\Facades\Http;

test('driver sends POST to Semaphore Priority API with correct params', function () {
    config([
        'sms.semaphore.api_key' => 'test-api-key',
        'sms.semaphore.sender_name' => 'NAVOTAS',
    ]);

    Http::fake([
        'api.semaphore.co/*' => Http::response([['message_id' => 123]], 200),
    ]);

    $driver = new SemaphoreSmsDriver;
    $result = $driver->send('09171234567', 'Hello world');

    expect($result)->toBeInstanceOf(SmsResult::class)
        ->and($result->success)->toBeTrue();

    Http::assertSent(function ($request) {
        return $request->url() === 'https://api.semaphore.co/api/v4/priority'
            && $request['apikey'] === 'test-api-key'
            && $request['number'] === '09171234567'
            && $request['message'] === 'Hello world'
            && $request['sendername'] === 'NAVOTAS';
    });
});

test('driver returns failure result on non-200 response', function () {
    config([
        'sms.semaphore.api_key' => 'test-api-key',
        'sms.semaphore.sender_name' => 'SEMAPHORE',
    ]);

    Http::fake([
        'api.semaphore.co/*' => Http::response('Server Error', 500),
    ]);

    $driver = new SemaphoreSmsDriver;
    $result = $driver->send('09171234567', 'Hello world');

    expect($result->success)->toBeFalse()
        ->and($result->errorMessage)->toContain('500');
});

test('driver uses config values for api key and sender name', function () {
    config([
        'sms.semaphore.api_key' => 'my-custom-key',
        'sms.semaphore.sender_name' => 'CUSTOM',
    ]);

    Http::fake([
        'api.semaphore.co/*' => Http::response([['message_id' => 456]], 200),
    ]);

    $driver = new SemaphoreSmsDriver;
    $driver->send('09179999999', 'Test');

    Http::assertSent(function ($request) {
        return $request['apikey'] === 'my-custom-key'
            && $request['sendername'] === 'CUSTOM';
    });
});

test('driver uses default sender name when not configured', function () {
    config([
        'sms.semaphore.api_key' => 'test-key',
        'sms.semaphore.sender_name' => null,
    ]);

    Http::fake([
        'api.semaphore.co/*' => Http::response([['message_id' => 789]], 200),
    ]);

    $driver = new SemaphoreSmsDriver;
    $driver->send('09171234567', 'Test');

    Http::assertSent(function ($request) {
        return $request['sendername'] === 'SEMAPHORE';
    });
});
