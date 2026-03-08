<?php

use App\Enums\AccidentPartyType;
use App\Models\Accident;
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

test('accidents page is displayed', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('accidents.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('modules/accidents/Index'));
});

test('guests are redirected to login', function () {
    $this->get(route('accidents.index'))
        ->assertRedirect('/login');
});

test('index returns accident records', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Accident::factory()->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('accidents.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('accidents.data', 1)
        );
});

test('index filters by date range', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Accident::factory()->create([
        'accident_date' => '2026-01-15',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    Accident::factory()->create([
        'accident_date' => '2026-03-15',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('accidents.index', [
            'date_from' => '2026-03-01',
            'date_to' => '2026-03-31',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('accidents.data', 1)
        );
});

test('index filters by barangay_id', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay1 = Barangay::factory()->create();
    $barangay2 = Barangay::factory()->create();

    Accident::factory()->create([
        'barangay_id' => $barangay1->id,
        'created_by' => $user->id,
    ]);

    Accident::factory()->create([
        'barangay_id' => $barangay2->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('accidents.index', [
            'barangay_id' => $barangay1->id,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('accidents.data', 1)
        );
});

test('index filters by party_type', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Accident::factory()->create([
        'party_type' => AccidentPartyType::Individual,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    Accident::factory()->create([
        'party_type' => AccidentPartyType::Pedestrian,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('accidents.index', [
            'party_type' => 'Individual',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('accidents.data', 1)
        );
});

test('index sorts by column', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('accidents.index', ['sort' => 'doc_number', 'direction' => 'asc']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('modules/accidents/Index'));
});

test('index paginates with default 25', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    Accident::factory()->count(30)->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('accidents.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('accidents.data', 25)
        );
});

test('operator can update an accident', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    $accident = Accident::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('accidents.update', $accident), [
            'accident_date' => '2026-03-05',
            'party_type' => 'Pedestrian',
            'barangay_id' => $barangay->id,
            'operator_id' => $operator->id,
            'ovr_number' => 'OVR-5678',
            'notes' => 'Updated accident notes',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Accident updated successfully.');

    $accident->refresh();

    expect($accident->party_type)->toBe(AccidentPartyType::Pedestrian)
        ->and($accident->ovr_number)->toBe('OVR-5678')
        ->and($accident->notes)->toBe('Updated accident notes');
});

test('update adds new photos via Spatie MediaLibrary', function () {
    Storage::fake('media');

    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $accident = Accident::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('accidents.update', $accident), [
            'accident_date' => '2026-03-05',
            'party_type' => 'Individual',
            'barangay_id' => $barangay->id,
            'photo' => UploadedFile::fake()->image('scene.jpg'),
            'ovr_photo' => UploadedFile::fake()->image('ovr.jpg'),
        ])
        ->assertRedirect();

    $accident->refresh();

    expect($accident->getFirstMediaUrl('photo'))->not->toBeEmpty()
        ->and($accident->getFirstMediaUrl('ovr_photo'))->not->toBeEmpty();
});

test('doc_number is not updatable', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $accident = Accident::factory()->create([
        'doc_number' => '260301-0001A',
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('accidents.update', $accident), [
            'accident_date' => '2026-03-05',
            'party_type' => 'Individual',
            'barangay_id' => $barangay->id,
            'doc_number' => '999999-9999A',
        ])
        ->assertRedirect();

    expect($accident->fresh()->doc_number)->toBe('260301-0001A');
});

test('admin can update any accident', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $barangay = Barangay::factory()->create();
    $accident = Accident::factory()->create([
        'barangay_id' => $barangay->id,
    ]);

    $this->actingAs($admin)
        ->put(route('accidents.update', $accident), [
            'accident_date' => '2026-03-05',
            'party_type' => 'Passenger',
            'barangay_id' => $barangay->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($accident->fresh()->party_type)->toBe(AccidentPartyType::Passenger);
});

test('party_type must be a valid enum value', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $accident = Accident::factory()->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('accidents.update', $accident), [
            'accident_date' => '2026-03-05',
            'party_type' => 'InvalidType',
            'barangay_id' => $barangay->id,
        ])
        ->assertSessionHasErrors('party_type');
});

test('index returns partyTypes and operators as props', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('accidents.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('partyTypes')
            ->has('operators')
        );
});
