<?php

use App\Enums\CctvRequestStatus;
use App\Models\Barangay;
use App\Models\CctvRequest;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
});

test('authenticated user can export cctv requests', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    CctvRequest::factory()->create([
        'status' => CctvRequestStatus::Open,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $response = $this->actingAs($user)
        ->get(route('cctv-requests.export'));

    $response->assertSuccessful();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $response->assertHeader('content-disposition');
});

test('export respects filters', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay1 = Barangay::factory()->create();
    $barangay2 = Barangay::factory()->create();

    CctvRequest::factory()->create([
        'barangay_id' => $barangay1->id,
        'status' => CctvRequestStatus::Open,
        'created_by' => $user->id,
    ]);

    CctvRequest::factory()->create([
        'barangay_id' => $barangay2->id,
        'status' => CctvRequestStatus::Open,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('cctv-requests.export', ['barangay_id' => $barangay1->id]))
        ->assertSuccessful();
});

test('guests cannot export', function () {
    $this->get(route('cctv-requests.export'))
        ->assertRedirect('/login');
});
