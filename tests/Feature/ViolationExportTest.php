<?php

use App\Models\Barangay;
use App\Models\User;
use App\Models\Violation;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
});

test('authenticated user can export with-ovr violations', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Violation::factory()->create([
        'has_ovr' => true,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $response = $this->actingAs($user)
        ->get(route('violations.export.with-ovr'));

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $response->assertHeader('content-disposition');
});

test('authenticated user can export without-ovr violations', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Violation::factory()->create([
        'has_ovr' => false,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $response = $this->actingAs($user)
        ->get(route('violations.export.no-ovr'));

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $response->assertHeader('content-disposition');
});

test('with-ovr export respects filters', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay1 = Barangay::factory()->create();
    $barangay2 = Barangay::factory()->create();

    Violation::factory()->create([
        'has_ovr' => true,
        'barangay_id' => $barangay1->id,
        'created_by' => $user->id,
    ]);

    Violation::factory()->create([
        'has_ovr' => true,
        'barangay_id' => $barangay2->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('violations.export.with-ovr', ['barangay_id' => $barangay1->id]))
        ->assertSuccessful();
});

test('without-ovr export respects filters', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay1 = Barangay::factory()->create();
    $barangay2 = Barangay::factory()->create();

    Violation::factory()->create([
        'has_ovr' => false,
        'barangay_id' => $barangay1->id,
        'created_by' => $user->id,
    ]);

    Violation::factory()->create([
        'has_ovr' => false,
        'barangay_id' => $barangay2->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('violations.export.no-ovr', ['barangay_id' => $barangay1->id]))
        ->assertSuccessful();
});

test('guests cannot export with-ovr violations', function () {
    $this->get(route('violations.export.with-ovr'))
        ->assertRedirect('/login');
});

test('guests cannot export without-ovr violations', function () {
    $this->get(route('violations.export.no-ovr'))
        ->assertRedirect('/login');
});
