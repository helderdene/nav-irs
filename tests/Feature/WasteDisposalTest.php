<?php

use App\Models\Barangay;
use App\Models\Operator;
use App\Models\User;
use App\Models\WasteDisposal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
});

test('waste disposals page is displayed', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('waste-disposals.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('modules/waste-disposals/Index'));
});

test('guests are redirected to login', function () {
    $this->get(route('waste-disposals.index'))
        ->assertRedirect('/login');
});

test('index returns waste disposal records', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    WasteDisposal::factory()->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('waste-disposals.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('wasteDisposals.data', 1)
        );
});

test('index filters by date range', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    WasteDisposal::factory()->create([
        'incident_date' => '2026-01-15',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    WasteDisposal::factory()->create([
        'incident_date' => '2026-03-15',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('waste-disposals.index', [
            'date_from' => '2026-03-01',
            'date_to' => '2026-03-31',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('wasteDisposals.data', 1)
        );
});

test('index filters by barangay_id', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay1 = Barangay::factory()->create();
    $barangay2 = Barangay::factory()->create();

    WasteDisposal::factory()->create([
        'barangay_id' => $barangay1->id,
        'created_by' => $user->id,
    ]);

    WasteDisposal::factory()->create([
        'barangay_id' => $barangay2->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('waste-disposals.index', [
            'barangay_id' => $barangay1->id,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('wasteDisposals.data', 1)
        );
});

test('index filters by cleanup_status cleaned', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    WasteDisposal::factory()->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
        'cleanup_at' => now(),
    ]);

    WasteDisposal::factory()->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
        'cleanup_at' => null,
    ]);

    $this->actingAs($user)
        ->get(route('waste-disposals.index', [
            'cleanup_status' => 'cleaned',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('wasteDisposals.data', 1)
        );
});

test('index filters by cleanup_status pending', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    WasteDisposal::factory()->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
        'cleanup_at' => now(),
    ]);

    WasteDisposal::factory()->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
        'cleanup_at' => null,
    ]);

    $this->actingAs($user)
        ->get(route('waste-disposals.index', [
            'cleanup_status' => 'pending',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('wasteDisposals.data', 1)
        );
});

test('index sorts by column', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('waste-disposals.index', ['sort' => 'doc_number', 'direction' => 'asc']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('modules/waste-disposals/Index'));
});

test('index paginates with default 25', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    WasteDisposal::factory()->count(30)->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('waste-disposals.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('wasteDisposals.data', 25)
        );
});

test('operator can update a waste disposal', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    $wasteDisposal = WasteDisposal::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('waste-disposals.update', $wasteDisposal), [
            'incident_date' => '2026-03-05',
            'barangay_id' => $barangay->id,
            'operator_id' => $operator->id,
            'action_taken' => 'Cleaned area',
            'cenro_notes' => 'CENRO approved',
            'cleanup_at' => '2026-03-06',
            'notes' => 'Updated waste disposal notes',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Waste disposal updated successfully.');

    $wasteDisposal->refresh();

    expect($wasteDisposal->action_taken)->toBe('Cleaned area')
        ->and($wasteDisposal->cenro_notes)->toBe('CENRO approved')
        ->and($wasteDisposal->notes)->toBe('Updated waste disposal notes')
        ->and($wasteDisposal->cleanup_at)->not->toBeNull();
});

test('update adds before and after photos via Spatie MediaLibrary', function () {
    Storage::fake('media');

    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $wasteDisposal = WasteDisposal::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('waste-disposals.update', $wasteDisposal), [
            'incident_date' => '2026-03-05',
            'barangay_id' => $barangay->id,
            'photo_before' => UploadedFile::fake()->image('before.jpg'),
            'photo_after' => UploadedFile::fake()->image('after.jpg'),
        ])
        ->assertRedirect();

    $wasteDisposal->refresh();

    expect($wasteDisposal->getFirstMediaUrl('photo_before'))->not->toBeEmpty()
        ->and($wasteDisposal->getFirstMediaUrl('photo_after'))->not->toBeEmpty();
});

test('doc_number is not updatable', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $wasteDisposal = WasteDisposal::factory()->create([
        'doc_number' => '260301-0001W',
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('waste-disposals.update', $wasteDisposal), [
            'incident_date' => '2026-03-05',
            'barangay_id' => $barangay->id,
            'doc_number' => '999999-9999W',
        ])
        ->assertRedirect();

    expect($wasteDisposal->fresh()->doc_number)->toBe('260301-0001W');
});

test('admin can update any waste disposal', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $barangay = Barangay::factory()->create();
    $wasteDisposal = WasteDisposal::factory()->create([
        'barangay_id' => $barangay->id,
    ]);

    $this->actingAs($admin)
        ->put(route('waste-disposals.update', $wasteDisposal), [
            'incident_date' => '2026-03-05',
            'barangay_id' => $barangay->id,
            'action_taken' => 'Admin update',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($wasteDisposal->fresh()->action_taken)->toBe('Admin update');
});

test('index returns barangays and operators as props', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('waste-disposals.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('barangays')
            ->has('operators')
        );
});
