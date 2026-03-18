<?php

use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Services\FieldSchemaValidator;
use Database\Seeders\IncidentTypeSeeder;

test('seeder creates 3 categories', function () {
    $this->seed(IncidentTypeSeeder::class);

    expect(IncidentCategory::count())->toBe(3);
});

test('seeder creates 7 incident types', function () {
    $this->seed(IncidentTypeSeeder::class);

    expect(IncidentType::count())->toBe(7);
});

test('vio-ovr has 8 fields in schema', function () {
    $this->seed(IncidentTypeSeeder::class);

    $type = IncidentType::query()->where('slug', 'vio-ovr')->first();

    expect($type->field_schema)->toHaveCount(8);
});

test('request has 9 fields in schema', function () {
    $this->seed(IncidentTypeSeeder::class);

    $type = IncidentType::query()->where('slug', 'request')->first();

    expect($type->field_schema)->toHaveCount(9);
});

test('both violation types share violation module', function () {
    $this->seed(IncidentTypeSeeder::class);

    $vioOvr = IncidentType::query()->where('slug', 'vio-ovr')->first();
    $vioNoOvr = IncidentType::query()->where('slug', 'vio-no-ovr')->first();

    expect($vioOvr->doc_number_module)->toBe('violation')
        ->and($vioNoOvr->doc_number_module)->toBe('violation');
});

test('all types have valid field_schemas', function () {
    $this->seed(IncidentTypeSeeder::class);

    $validator = new FieldSchemaValidator;

    IncidentType::all()->each(function (IncidentType $type) use ($validator) {
        expect($validator->isValid($type->field_schema))
            ->toBeTrue("field_schema for {$type->slug} is invalid: ".implode(', ', $validator->validate($type->field_schema)));
    });
});

test('vio-ovr violation_type options has 21 items', function () {
    $this->seed(IncidentTypeSeeder::class);

    $type = IncidentType::query()->where('slug', 'vio-ovr')->first();
    $violationTypeField = collect($type->field_schema)->firstWhere('key', 'violation_type');

    expect($violationTypeField['options'])->toHaveCount(21);
});

test('seeder is idempotent', function () {
    $this->seed(IncidentTypeSeeder::class);
    $this->seed(IncidentTypeSeeder::class);

    expect(IncidentCategory::count())->toBe(3)
        ->and(IncidentType::count())->toBe(7);
});
