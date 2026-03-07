<?php

use App\Models\Barangay;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

test('creating a model logs activity with user and action', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $barangay = Barangay::create([
        'name' => 'Tanza 1',
        'is_active' => true,
    ]);

    $activity = Activity::all()->last();

    expect($activity)->not->toBeNull()
        ->and($activity->event)->toBe('created')
        ->and($activity->causer_type)->toBe(User::class)
        ->and($activity->causer_id)->toBe($user->id)
        ->and($activity->subject_type)->toBe(Barangay::class)
        ->and($activity->subject_id)->toBe($barangay->id);
});

test('updating a model logs changed fields', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $barangay = Barangay::create([
        'name' => 'Tanza 1',
        'is_active' => true,
    ]);

    $barangay->update(['name' => 'Tanza 2']);

    $activity = Activity::all()->last();

    expect($activity->event)->toBe('updated')
        ->and($activity->properties['old']['name'])->toBe('Tanza 1')
        ->and($activity->properties['attributes']['name'])->toBe('Tanza 2');
});

test('deleting a model logs activity', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $barangay = Barangay::create([
        'name' => 'Tanza 1',
        'is_active' => true,
    ]);

    $barangay->delete();

    $activity = Activity::all()->last();

    expect($activity->event)->toBe('deleted')
        ->and($activity->subject_type)->toBe(Barangay::class);
});

test('activity log captures IP address from request', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    request()->server->set('REMOTE_ADDR', '192.168.1.100');

    $barangay = Barangay::create([
        'name' => 'Tanza 1',
        'is_active' => true,
    ]);

    $activity = Activity::all()->last();

    expect($activity->properties->get('ip'))->toBe('192.168.1.100');
});

test('activity log does not log empty changes', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $barangay = Barangay::create([
        'name' => 'Tanza 1',
        'is_active' => true,
    ]);

    $countAfterCreate = Activity::count();

    $barangay->update(['name' => 'Tanza 1', 'is_active' => true]);

    expect(Activity::count())->toBe($countAfterCreate);
});
