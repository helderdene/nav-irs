<?php

use App\Models\Operator;
use App\Models\User;
use App\Models\Violation;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
});

it('allows admin to update any record', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $operator = Operator::factory()->create();
    $violation = Violation::factory()->create(['operator_id' => $operator->id]);

    $this->actingAs($admin)
        ->put(route('violations.update', $violation), [
            'violation_date' => '2026-01-15',
            'violation_type' => 'No Helmet',
            'barangay_id' => $violation->barangay_id,
        ])
        ->assertRedirect();

    expect($violation->fresh()->violation_type)->toBe('No Helmet');
});

it('allows operator to update own record', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $violation = Violation::factory()->create(['operator_id' => $operator->id]);

    $this->actingAs($user)
        ->put(route('violations.update', $violation), [
            'violation_date' => '2026-01-15',
            'violation_type' => 'Illegal Parking',
            'barangay_id' => $violation->barangay_id,
        ])
        ->assertRedirect();

    expect($violation->fresh()->violation_type)->toBe('Illegal Parking');
});

it('denies operator from updating another operators record', function () {
    $operatorA = Operator::factory()->create();
    $operatorB = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operatorA->id]);
    $user->assignRole('operator');

    $violation = Violation::factory()->create(['operator_id' => $operatorB->id]);

    $this->actingAs($user)
        ->put(route('violations.update', $violation), [
            'violation_date' => '2026-01-15',
            'violation_type' => 'No Helmet',
            'barangay_id' => $violation->barangay_id,
        ])
        ->assertForbidden();
});

it('denies enforcer from updating any record', function () {
    $user = User::factory()->create();
    $user->assignRole('enforcer');

    $violation = Violation::factory()->create();

    $this->actingAs($user)
        ->put(route('violations.update', $violation), [
            'violation_date' => '2026-01-15',
            'violation_type' => 'No Helmet',
            'barangay_id' => $violation->barangay_id,
        ])
        ->assertForbidden();
});

it('only allows admin to edit record with null operator_id', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $violation = Violation::factory()->create(['operator_id' => null]);

    $this->actingAs($user)
        ->put(route('violations.update', $violation), [
            'violation_date' => '2026-01-15',
            'violation_type' => 'No Helmet',
            'barangay_id' => $violation->barangay_id,
        ])
        ->assertForbidden();

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->put(route('violations.update', $violation), [
            'violation_date' => '2026-01-15',
            'violation_type' => 'Illegal Parking',
            'barangay_id' => $violation->barangay_id,
        ])
        ->assertRedirect();

    expect($violation->fresh()->violation_type)->toBe('Illegal Parking');
});
