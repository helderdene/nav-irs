<?php

use App\Models\Barangay;
use App\Models\Incident;
use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Models\Operator;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonInterface;

test('incident can be created with factory', function () {
    $incident = Incident::factory()->create();

    expect(Incident::count())->toBe(1)
        ->and($incident)->toBeInstanceOf(Incident::class);
});

test('incident belongsTo incidentType', function () {
    $incident = Incident::factory()->create();

    expect($incident->incidentType)->toBeInstanceOf(IncidentType::class);
});

test('incident belongsTo barangay', function () {
    $incident = Incident::factory()->create();

    expect($incident->barangay)->toBeInstanceOf(Barangay::class);
});

test('incident belongsTo operator', function () {
    $incident = Incident::factory()->create();

    expect($incident->operator)->toBeInstanceOf(Operator::class);
});

test('incident belongsTo creator', function () {
    $incident = Incident::factory()->create();

    expect($incident->creator)->toBeInstanceOf(User::class);
});

test('incident morphMany tickets', function () {
    $incident = Incident::factory()->create();

    Ticket::factory()->create([
        'ticketable_type' => 'incident',
        'ticketable_id' => $incident->id,
    ]);

    expect($incident->tickets)->toHaveCount(1)
        ->and($incident->tickets->first())->toBeInstanceOf(Ticket::class);
});

test('custom_fields is cast to array', function () {
    $customFields = ['violation_type' => 'No Helmet', 'plate_number' => 'ABC-123'];
    $incident = Incident::factory()->create(['custom_fields' => $customFields]);

    $incident->refresh();

    expect($incident->custom_fields)->toBeArray()
        ->and($incident->custom_fields)->toBe($customFields);
});

test('date is cast to date', function () {
    $incident = Incident::factory()->create(['date' => '2026-03-18']);

    $incident->refresh();

    expect($incident->date)->toBeInstanceOf(CarbonInterface::class);
});

test('incident soft deletes', function () {
    $incident = Incident::factory()->create();

    $incident->delete();

    expect($incident->trashed())->toBeTrue()
        ->and(Incident::withTrashed()->count())->toBe(1)
        ->and(Incident::count())->toBe(0);
});

test('incident has photos media collection', function () {
    $incident = Incident::factory()->create();

    $media = $incident->getMedia('photos');

    expect($media)->toBeEmpty();
});

test('incident category accessor returns category through type', function () {
    $category = IncidentCategory::factory()->create();
    $type = IncidentType::factory()->create(['incident_category_id' => $category->id]);
    $incident = Incident::factory()->create(['incident_type_id' => $type->id]);

    $result = $incident->category;

    expect($result)->toBeInstanceOf(IncidentCategory::class)
        ->and($result->id)->toBe($category->id);
});
