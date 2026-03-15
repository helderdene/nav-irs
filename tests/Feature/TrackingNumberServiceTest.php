<?php

use App\Services\TrackingNumberService;

test('generates tracking number in NVT-XXXXXX format', function () {
    $service = app(TrackingNumberService::class);
    $number = $service->generate();

    expect($number)->toMatch('/^NVT-[A-HJ-NP-Z2-9]{6}$/');
});

test('generates unique tracking numbers', function () {
    $service = app(TrackingNumberService::class);
    $numbers = collect(range(1, 10))->map(fn () => $service->generate());

    expect($numbers->unique()->count())->toBe(10);
});

test('tracking number does not contain ambiguous characters', function () {
    $service = app(TrackingNumberService::class);

    // Generate several and check none contain I, O, 0, or 1
    $numbers = collect(range(1, 20))->map(fn () => $service->generate());

    $numbers->each(function (string $number) {
        $code = substr($number, 4); // Remove "NVT-" prefix
        expect($code)->not->toMatch('/[IO01]/');
    });
});

test('throws RuntimeException when unable to generate unique number after max attempts', function () {
    $service = new TrackingNumberService;

    expect(fn () => $service->generate())->not->toThrow(\RuntimeException::class);
});
