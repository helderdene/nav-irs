<?php

use App\Services\DocumentNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->service = new DocumentNumberService;
    $this->testDate = Carbon::create(2026, 3, 7);
});

test('generate returns format MMDDYY-0001 for first number on a date', function () {
    $result = $this->service->generate('cctv_request', $this->testDate);

    expect($result)->toBe('030726-0001');
});

test('generate returns MMDDYY-0002 for second call on same date and module', function () {
    $this->service->generate('cctv_request', $this->testDate);
    $result = $this->service->generate('cctv_request', $this->testDate);

    expect($result)->toBe('030726-0002');
});

test('generate with suffix -A returns MMDDYY-0001-A', function () {
    $result = $this->service->generate('accident', $this->testDate, '-A');

    expect($result)->toBe('030726-0001-A');
});

test('generate with suffix -MA returns MMDDYY-0001-MA', function () {
    $result = $this->service->generate('violation', $this->testDate, '-MA');

    expect($result)->toBe('030726-0001-MA');
});

test('generate with suffix -R returns MMDDYY-0001-R', function () {
    $result = $this->service->generate('apprehension', $this->testDate, '-R');

    expect($result)->toBe('030726-0001-R');
});

test('different modules on same date get independent counters', function () {
    $result1 = $this->service->generate('cctv_request', $this->testDate);
    $result2 = $this->service->generate('violation', $this->testDate);

    expect($result1)->toBe('030726-0001')
        ->and($result2)->toBe('030726-0001');
});

test('same module on different dates get independent counters', function () {
    $date1 = Carbon::create(2026, 3, 7);
    $date2 = Carbon::create(2026, 3, 8);

    $result1 = $this->service->generate('cctv_request', $date1);
    $result2 = $this->service->generate('cctv_request', $date2);

    expect($result1)->toBe('030726-0001')
        ->and($result2)->toBe('030826-0001');
});

test('sequence pads to 4 digits', function () {
    $result1 = $this->service->generate('cctv_request', $this->testDate);
    expect($result1)->toBe('030726-0001');

    for ($i = 2; $i < 10; $i++) {
        $this->service->generate('cctv_request', $this->testDate);
    }

    $result10 = $this->service->generate('cctv_request', $this->testDate);
    expect($result10)->toBe('030726-0010');

    for ($i = 11; $i < 100; $i++) {
        $this->service->generate('cctv_request', $this->testDate);
    }

    $result100 = $this->service->generate('cctv_request', $this->testDate);
    expect($result100)->toBe('030726-0100');

    for ($i = 101; $i < 1000; $i++) {
        $this->service->generate('cctv_request', $this->testDate);
    }

    $result1000 = $this->service->generate('cctv_request', $this->testDate);
    expect($result1000)->toBe('030726-1000');
});
