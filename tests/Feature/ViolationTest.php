<?php

use App\Models\Barangay;
use App\Models\Operator;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
});

test('violations page is displayed', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('violations.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('modules/violations/Index'));
});

test('guests are redirected to login', function () {
    $this->get(route('violations.index'))
        ->assertRedirect('/login');
});

test('index with tab=with-ovr returns only has_ovr=true violations', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Violation::factory()->create([
        'has_ovr' => true,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    Violation::factory()->create([
        'has_ovr' => false,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('violations.index', ['tab' => 'with-ovr']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('violations.data', 1)
            ->where('tab', 'with-ovr')
        );
});

test('index with tab=without-ovr returns only has_ovr=false violations', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Violation::factory()->create([
        'has_ovr' => true,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    Violation::factory()->create([
        'has_ovr' => false,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('violations.index', ['tab' => 'without-ovr']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('violations.data', 1)
            ->where('tab', 'without-ovr')
        );
});

test('index defaults to with-ovr tab when no tab param', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    Violation::factory()->create([
        'has_ovr' => true,
        'created_by' => $user->id,
    ]);

    Violation::factory()->create([
        'has_ovr' => false,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('violations.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('tab', 'with-ovr')
            ->has('violations.data', 1)
        );
});

test('index filters by date range', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Violation::factory()->create([
        'has_ovr' => true,
        'violation_date' => '2026-01-15',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    Violation::factory()->create([
        'has_ovr' => true,
        'violation_date' => '2026-03-15',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('violations.index', [
            'tab' => 'with-ovr',
            'date_from' => '2026-03-01',
            'date_to' => '2026-03-31',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('violations.data', 1)
        );
});

test('index filters by violation_type', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Violation::factory()->create([
        'has_ovr' => true,
        'violation_type' => 'Illegal Parking',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    Violation::factory()->create([
        'has_ovr' => true,
        'violation_type' => 'No Helmet',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('violations.index', [
            'tab' => 'with-ovr',
            'violation_type' => 'Illegal Parking',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('violations.data', 1)
        );
});

test('index filters by barangay_id', function () {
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
        ->get(route('violations.index', [
            'tab' => 'with-ovr',
            'barangay_id' => $barangay1->id,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('violations.data', 1)
        );
});

test('index sorts by column', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('violations.index', ['sort' => 'doc_number', 'direction' => 'asc']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('modules/violations/Index'));
});

test('index paginates with default 25', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Violation::factory()->count(30)->create([
        'has_ovr' => true,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('violations.index', ['tab' => 'with-ovr']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('violations.data', 25)
        );
});

test('operator can update a violation', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    $violation = Violation::factory()->create([
        'has_ovr' => true,
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('violations.update', $violation), [
            'violation_date' => '2026-03-05',
            'violation_type' => 'Illegal Parking',
            'barangay_id' => $barangay->id,
            'operator_id' => $operator->id,
            'enforcer_name' => 'Juan Cruz',
            'ovr_number' => 'OVR-1234',
            'notes' => 'Updated notes',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Violation updated successfully.');

    $violation->refresh();

    expect($violation->violation_type)->toBe('Illegal Parking')
        ->and($violation->enforcer_name)->toBe('Juan Cruz')
        ->and($violation->ovr_number)->toBe('OVR-1234')
        ->and($violation->notes)->toBe('Updated notes');
});

test('update adds new photos via Spatie MediaLibrary', function () {
    Storage::fake('media');

    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $violation = Violation::factory()->create([
        'has_ovr' => true,
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('violations.update', $violation), [
            'violation_date' => '2026-03-05',
            'violation_type' => 'Illegal Parking',
            'barangay_id' => $barangay->id,
            'photo_before' => UploadedFile::fake()->image('before.jpg'),
            'photo_after' => UploadedFile::fake()->image('after.jpg'),
            'ovr_photo' => UploadedFile::fake()->image('ovr.jpg'),
        ])
        ->assertRedirect();

    $violation->refresh();

    expect($violation->getFirstMediaUrl('photo_before'))->not->toBeEmpty()
        ->and($violation->getFirstMediaUrl('photo_after'))->not->toBeEmpty()
        ->and($violation->getFirstMediaUrl('ovr_photo'))->not->toBeEmpty();
});

test('doc_number is not updatable', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $violation = Violation::factory()->create([
        'has_ovr' => true,
        'doc_number' => '260301-0001A',
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('violations.update', $violation), [
            'violation_date' => '2026-03-05',
            'violation_type' => 'Illegal Parking',
            'barangay_id' => $barangay->id,
            'doc_number' => '999999-9999A',
        ])
        ->assertRedirect();

    expect($violation->fresh()->doc_number)->toBe('260301-0001A');
});

test('has_ovr is not updatable', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $violation = Violation::factory()->create([
        'has_ovr' => true,
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('violations.update', $violation), [
            'violation_date' => '2026-03-05',
            'violation_type' => 'Illegal Parking',
            'barangay_id' => $barangay->id,
            'has_ovr' => false,
        ])
        ->assertRedirect();

    expect($violation->fresh()->has_ovr)->toBeTrue();
});

test('admin can update any violation', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $barangay = Barangay::factory()->create();
    $violation = Violation::factory()->create([
        'has_ovr' => true,
        'barangay_id' => $barangay->id,
    ]);

    $this->actingAs($admin)
        ->put(route('violations.update', $violation), [
            'violation_date' => '2026-03-05',
            'violation_type' => 'No Helmet',
            'barangay_id' => $barangay->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($violation->fresh()->violation_type)->toBe('No Helmet');
});

test('index returns violationTypes and vehicleTypes as props', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('violations.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('violationTypes')
            ->has('vehicleTypes')
        );
});

test('props include tab value matching request', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('violations.index', ['tab' => 'without-ovr']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('tab', 'without-ovr')
        );
});
