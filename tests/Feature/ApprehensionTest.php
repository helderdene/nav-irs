<?php

use App\Models\Apprehension;
use App\Models\Barangay;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
});

test('apprehensions page is displayed', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('apprehensions.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('modules/apprehensions/Index'));
});

test('guests are redirected to login', function () {
    $this->get(route('apprehensions.index'))
        ->assertRedirect('/login');
});

test('index returns apprehension records', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Apprehension::factory()->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('apprehensions.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('apprehensions.data', 1)
        );
});

test('index filters by date range', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Apprehension::factory()->create([
        'apprehension_date' => '2026-01-15',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    Apprehension::factory()->create([
        'apprehension_date' => '2026-03-15',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('apprehensions.index', [
            'date_from' => '2026-03-01',
            'date_to' => '2026-03-31',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('apprehensions.data', 1)
        );
});

test('index filters by violation_type', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Apprehension::factory()->create([
        'violation_type' => 'Illegal Parking',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    Apprehension::factory()->create([
        'violation_type' => 'No License',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('apprehensions.index', [
            'violation_type' => 'Illegal Parking',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('apprehensions.data', 1)
        );
});

test('index filters by barangay_id', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay1 = Barangay::factory()->create();
    $barangay2 = Barangay::factory()->create();

    Apprehension::factory()->create([
        'barangay_id' => $barangay1->id,
        'created_by' => $user->id,
    ]);

    Apprehension::factory()->create([
        'barangay_id' => $barangay2->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('apprehensions.index', [
            'barangay_id' => $barangay1->id,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('apprehensions.data', 1)
        );
});

test('index sorts by column', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('apprehensions.index', ['sort' => 'doc_number', 'direction' => 'asc']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('modules/apprehensions/Index'));
});

test('index paginates with default 25', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Apprehension::factory()->count(30)->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('apprehensions.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('apprehensions.data', 25)
        );
});

test('operator can update an apprehension', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    $apprehension = Apprehension::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('apprehensions.update', $apprehension), [
            'apprehension_date' => '2026-03-05',
            'violation_type' => 'Illegal Parking',
            'barangay_id' => $barangay->id,
            'operator_id' => $operator->id,
            'ctpmo_name' => 'Officer Cruz',
            'ovr_number' => 'OVR-1234',
            'notes' => 'Updated notes',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Apprehension updated successfully.');

    $apprehension->refresh();

    expect($apprehension->violation_type)->toBe('Illegal Parking')
        ->and($apprehension->ctpmo_name)->toBe('Officer Cruz')
        ->and($apprehension->ovr_number)->toBe('OVR-1234')
        ->and($apprehension->notes)->toBe('Updated notes');
});

test('update adds new photos via Spatie MediaLibrary', function () {
    Storage::fake('media');

    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $apprehension = Apprehension::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('apprehensions.update', $apprehension), [
            'apprehension_date' => '2026-03-05',
            'violation_type' => 'Illegal Parking',
            'barangay_id' => $barangay->id,
            'apprehension_photo' => UploadedFile::fake()->image('scene.jpg'),
            'ovr_photo' => UploadedFile::fake()->image('ovr.jpg'),
        ])
        ->assertRedirect();

    $apprehension->refresh();

    expect($apprehension->getFirstMediaUrl('apprehension_photo'))->not->toBeEmpty()
        ->and($apprehension->getFirstMediaUrl('ovr_photo'))->not->toBeEmpty();
});

test('doc_number is not updatable', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $apprehension = Apprehension::factory()->create([
        'doc_number' => '260301-0001A',
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('apprehensions.update', $apprehension), [
            'apprehension_date' => '2026-03-05',
            'violation_type' => 'Illegal Parking',
            'barangay_id' => $barangay->id,
            'doc_number' => '999999-9999A',
        ])
        ->assertRedirect();

    expect($apprehension->fresh()->doc_number)->toBe('260301-0001A');
});

test('admin can update any apprehension', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $barangay = Barangay::factory()->create();
    $apprehension = Apprehension::factory()->create([
        'barangay_id' => $barangay->id,
    ]);

    $this->actingAs($admin)
        ->put(route('apprehensions.update', $apprehension), [
            'apprehension_date' => '2026-03-05',
            'violation_type' => 'No License',
            'barangay_id' => $barangay->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($apprehension->fresh()->violation_type)->toBe('No License');
});

test('index returns violationTypes vehicleTypes and operators as props', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('apprehensions.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('violationTypes')
            ->has('vehicleTypes')
            ->has('operators')
        );
});
