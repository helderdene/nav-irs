<?php

use App\Models\Barangay;
use App\Models\ElectricalIncident;
use App\Models\Operator;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
});

test('electrical incidents page is displayed', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('electrical-incidents.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('modules/electrical-incidents/Index'));
});

test('guests are redirected to login', function () {
    $this->get(route('electrical-incidents.index'))
        ->assertRedirect('/login');
});

test('index returns electrical incident records', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    ElectricalIncident::factory()->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('electrical-incidents.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('electricalIncidents.data', 1)
        );
});

test('index filters by date range', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    ElectricalIncident::factory()->create([
        'incident_date' => '2026-01-15',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    ElectricalIncident::factory()->create([
        'incident_date' => '2026-03-15',
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('electrical-incidents.index', [
            'date_from' => '2026-03-01',
            'date_to' => '2026-03-31',
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('electricalIncidents.data', 1)
        );
});

test('index filters by barangay_id', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay1 = Barangay::factory()->create();
    $barangay2 = Barangay::factory()->create();

    ElectricalIncident::factory()->create([
        'barangay_id' => $barangay1->id,
        'created_by' => $user->id,
    ]);

    ElectricalIncident::factory()->create([
        'barangay_id' => $barangay2->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('electrical-incidents.index', [
            'barangay_id' => $barangay1->id,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('electricalIncidents.data', 1)
        );
});

test('index sorts by column', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('electrical-incidents.index', ['sort' => 'doc_number', 'direction' => 'asc']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('modules/electrical-incidents/Index'));
});

test('index paginates with default 25', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    ElectricalIncident::factory()->count(30)->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('electrical-incidents.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('electricalIncidents.data', 25)
        );
});

test('operator can update an electrical incident', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    $electricalIncident = ElectricalIncident::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('electrical-incidents.update', $electricalIncident), [
            'incident_date' => '2026-03-05',
            'barangay_id' => $barangay->id,
            'operator_id' => $operator->id,
            'action_taken' => 'Repaired wiring',
            'notes' => 'Updated electrical incident notes',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Electrical incident updated successfully.');

    $electricalIncident->refresh();

    expect($electricalIncident->action_taken)->toBe('Repaired wiring')
        ->and($electricalIncident->notes)->toBe('Updated electrical incident notes');
});

test('update adds photo via Spatie MediaLibrary', function () {
    Storage::fake('media');

    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $electricalIncident = ElectricalIncident::factory()->create([
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('electrical-incidents.update', $electricalIncident), [
            'incident_date' => '2026-03-05',
            'barangay_id' => $barangay->id,
            'photo' => UploadedFile::fake()->image('incident.jpg'),
        ])
        ->assertRedirect();

    $electricalIncident->refresh();

    expect($electricalIncident->getFirstMediaUrl('photo'))->not->toBeEmpty();
});

test('doc_number is not updatable', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $electricalIncident = ElectricalIncident::factory()->create([
        'doc_number' => '260301-0001E',
        'barangay_id' => $barangay->id,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('electrical-incidents.update', $electricalIncident), [
            'incident_date' => '2026-03-05',
            'barangay_id' => $barangay->id,
            'doc_number' => '999999-9999E',
        ])
        ->assertRedirect();

    expect($electricalIncident->fresh()->doc_number)->toBe('260301-0001E');
});

test('admin can update any electrical incident', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $barangay = Barangay::factory()->create();
    $electricalIncident = ElectricalIncident::factory()->create([
        'barangay_id' => $barangay->id,
    ]);

    $this->actingAs($admin)
        ->put(route('electrical-incidents.update', $electricalIncident), [
            'incident_date' => '2026-03-05',
            'barangay_id' => $barangay->id,
            'action_taken' => 'Admin update',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($electricalIncident->fresh()->action_taken)->toBe('Admin update');
});

test('index returns barangays and operators as props', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('electrical-incidents.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('barangays')
            ->has('operators')
        );
});
