<?php

use App\Models\IncidentCategory;
use App\Models\IncidentType;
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

test('generateForType uses type doc_number_module and doc_number_suffix', function () {
    $type = IncidentType::factory()->create([
        'doc_number_module' => 'violation',
        'doc_number_suffix' => '-A',
    ]);

    $result = $this->service->generateForType($type, $this->testDate);

    expect($result)->toBe('030726-0001-A');
});

test('generateForType falls back to slug when doc_number_module is null', function () {
    $type = IncidentType::factory()->create([
        'slug' => 'custom-type',
        'doc_number_module' => null,
        'doc_number_suffix' => '-X',
    ]);

    $result = $this->service->generateForType($type, $this->testDate);

    expect($result)->toBe('030726-0001-X');
});

test('generateForType falls back to empty suffix when doc_number_suffix is null', function () {
    $type = IncidentType::factory()->create([
        'doc_number_module' => 'test_module',
        'doc_number_suffix' => null,
    ]);

    $result = $this->service->generateForType($type, $this->testDate);

    expect($result)->toBe('030726-0001');
});

test('generateForType with shared module increments same counter', function () {
    $category = IncidentCategory::factory()->create();

    $typeA = IncidentType::factory()->create([
        'incident_category_id' => $category->id,
        'doc_number_module' => 'violation',
        'doc_number_suffix' => '-A',
    ]);

    $typeB = IncidentType::factory()->create([
        'incident_category_id' => $category->id,
        'doc_number_module' => 'violation',
        'doc_number_suffix' => '',
    ]);

    $resultA = $this->service->generateForType($typeA, $this->testDate);
    $resultB = $this->service->generateForType($typeB, $this->testDate);

    expect($resultA)->toBe('030726-0001-A')
        ->and($resultB)->toBe('030726-0002');
});
