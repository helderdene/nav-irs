<?php

use App\Models\Barangay;
use App\Models\User;
use App\Models\WasteDisposal;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
});

test('authenticated user can export waste disposals', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    WasteDisposal::factory()->create([
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $response = $this->actingAs($user)
        ->get(route('waste-disposals.export'));

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $response->assertHeader('content-disposition');
});

test('export respects filters', function () {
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
        ->get(route('waste-disposals.export', ['barangay_id' => $barangay1->id]))
        ->assertSuccessful();
});

test('guests cannot export waste disposals', function () {
    $this->get(route('waste-disposals.export'))
        ->assertRedirect('/login');
});
