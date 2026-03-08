<?php

use App\Enums\CctvRequestResult;
use App\Enums\CctvRequestStatus;
use App\Models\Barangay;
use App\Models\CctvRequest;
use App\Models\Operator;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
});

test('cctv requests page is displayed', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('cctv-requests.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('modules/cctv-requests/Index'));
});

test('guests are redirected to login', function () {
    $this->get(route('cctv-requests.index'))
        ->assertRedirect('/login');
});

test('operator can create a cctv request', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $operator = Operator::factory()->create();

    $this->actingAs($user)
        ->post(route('cctv-requests.store'), [
            'request_date' => '2026-03-01',
            'case_type' => 'Theft',
            'requesting_party' => 'Juan Dela Cruz',
            'location' => '123 Main St',
            'barangay_id' => $barangay->id,
            'operator_id' => $operator->id,
            'remarks' => 'Test remarks',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'CCTV request created successfully.');

    $cctvRequest = CctvRequest::query()->first();

    expect($cctvRequest)->not->toBeNull()
        ->and($cctvRequest->doc_number)->toMatch('/^\d{6}-\d{4}$/')
        ->and($cctvRequest->status)->toBe(CctvRequestStatus::Open)
        ->and($cctvRequest->created_by)->toBe($user->id);
});

test('case type other is required when case type is Other', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    $this->actingAs($user)
        ->post(route('cctv-requests.store'), [
            'request_date' => '2026-03-01',
            'case_type' => 'Other',
            'case_type_other' => '',
            'requesting_party' => 'Juan Dela Cruz',
            'barangay_id' => $barangay->id,
        ])
        ->assertSessionHasErrors('case_type_other');
});

test('operator can assign an active operator', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $operator = Operator::factory()->create();

    $this->actingAs($user)
        ->post(route('cctv-requests.store'), [
            'request_date' => '2026-03-01',
            'case_type' => 'Theft',
            'requesting_party' => 'Juan Dela Cruz',
            'barangay_id' => $barangay->id,
            'operator_id' => $operator->id,
        ])
        ->assertRedirect();

    expect(CctvRequest::query()->first()->operator_id)->toBe($operator->id);
});

test('result defaults to pending when omitted', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    $this->actingAs($user)
        ->post(route('cctv-requests.store'), [
            'request_date' => '2026-03-01',
            'case_type' => 'Theft',
            'requesting_party' => 'Juan Dela Cruz',
            'barangay_id' => $barangay->id,
        ])
        ->assertRedirect();

    expect(CctvRequest::query()->first()->result)->toBe(CctvRequestResult::Pending);
});

test('result can be set explicitly on create', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    $this->actingAs($user)
        ->post(route('cctv-requests.store'), [
            'request_date' => '2026-03-01',
            'case_type' => 'Theft',
            'requesting_party' => 'Juan Dela Cruz',
            'barangay_id' => $barangay->id,
            'result' => 'POSITIVE',
        ])
        ->assertRedirect();

    expect(CctvRequest::query()->first()->result)->toBe(CctvRequestResult::Positive);
});

test('validation rejects invalid data', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->post(route('cctv-requests.store'), [])
        ->assertSessionHasErrors(['request_date', 'case_type', 'requesting_party', 'barangay_id']);
});

test('operator can update open request', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $cctvRequest = CctvRequest::factory()->create([
        'status' => CctvRequestStatus::Open,
        'created_by' => $user->id,
        'operator_id' => $operator->id,
        'barangay_id' => $barangay->id,
        'case_type' => 'Theft',
    ]);

    $this->actingAs($user)
        ->put(route('cctv-requests.update', $cctvRequest), [
            'request_date' => '2026-03-05',
            'case_type' => 'Robbery / Hold-up',
            'requesting_party' => 'Updated Party',
            'barangay_id' => $barangay->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'CCTV request updated successfully.');

    $cctvRequest->refresh();

    expect($cctvRequest->requesting_party)->toBe('Updated Party')
        ->and($cctvRequest->case_type)->toBe('Robbery / Hold-up');
});

test('operator cannot update approved request', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();
    $cctvRequest = CctvRequest::factory()->create([
        'status' => CctvRequestStatus::Approved,
        'created_by' => $user->id,
        'operator_id' => $operator->id,
        'barangay_id' => $barangay->id,
        'case_type' => 'Theft',
    ]);

    $this->actingAs($user)
        ->put(route('cctv-requests.update', $cctvRequest), [
            'request_date' => '2026-03-05',
            'case_type' => 'Theft',
            'requesting_party' => 'Updated Party',
            'barangay_id' => $barangay->id,
        ])
        ->assertForbidden();
});

test('operator can submit open request for approval', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $cctvRequest = CctvRequest::factory()->create([
        'status' => CctvRequestStatus::Open,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->patch(route('cctv-requests.submit', $cctvRequest))
        ->assertRedirect()
        ->assertSessionHas('success', 'Request submitted for approval.');

    expect($cctvRequest->fresh()->status)->toBe(CctvRequestStatus::ForApproval);
});

test('cannot submit non-open request for approval', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $cctvRequest = CctvRequest::factory()->create([
        'status' => CctvRequestStatus::ForApproval,
        'operator_id' => $operator->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->patch(route('cctv-requests.submit', $cctvRequest))
        ->assertStatus(422);
});

test('operator can close open request', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $cctvRequest = CctvRequest::factory()->create([
        'status' => CctvRequestStatus::Open,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->patch(route('cctv-requests.close', $cctvRequest))
        ->assertRedirect()
        ->assertSessionHas('success', 'Request closed.');

    expect($cctvRequest->fresh()->status)->toBe(CctvRequestStatus::Closed);
});

test('operator can close for_approval request', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $cctvRequest = CctvRequest::factory()->create([
        'status' => CctvRequestStatus::ForApproval,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->patch(route('cctv-requests.close', $cctvRequest))
        ->assertRedirect()
        ->assertSessionHas('success', 'Request closed.');

    expect($cctvRequest->fresh()->status)->toBe(CctvRequestStatus::Closed);
});

test('admin can approve for_approval request with CSP number', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $cctvRequest = CctvRequest::factory()->create([
        'status' => CctvRequestStatus::ForApproval,
    ]);

    $this->actingAs($admin)
        ->patch(route('cctv-requests.approve', $cctvRequest), [
            'csp_number' => 'CSP-2026-001',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', 'Request approved.');

    $cctvRequest->refresh();

    expect($cctvRequest->status)->toBe(CctvRequestStatus::Approved)
        ->and($cctvRequest->csp_number)->toBe('CSP-2026-001')
        ->and($cctvRequest->approved_by)->toBe($admin->id)
        ->and($cctvRequest->approved_at)->not->toBeNull();
});

test('non-admin cannot approve request', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $cctvRequest = CctvRequest::factory()->create([
        'status' => CctvRequestStatus::ForApproval,
    ]);

    $this->actingAs($user)
        ->patch(route('cctv-requests.approve', $cctvRequest), [
            'csp_number' => 'CSP-2026-001',
        ])
        ->assertForbidden();
});

test('cannot approve non-for_approval request', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $cctvRequest = CctvRequest::factory()->create([
        'status' => CctvRequestStatus::Open,
    ]);

    $this->actingAs($admin)
        ->patch(route('cctv-requests.approve', $cctvRequest), [
            'csp_number' => 'CSP-2026-001',
        ])
        ->assertForbidden();
});

test('index filters by date range', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    CctvRequest::factory()->create([
        'request_date' => '2026-01-15',
        'status' => CctvRequestStatus::Open,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    CctvRequest::factory()->create([
        'request_date' => '2026-03-15',
        'status' => CctvRequestStatus::Open,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('cctv-requests.index', ['date_from' => '2026-03-01', 'date_to' => '2026-03-31']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('modules/cctv-requests/Index')
            ->has('requests.data', 1)
        );
});

test('index filters by result', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    CctvRequest::factory()->create([
        'result' => CctvRequestResult::Positive,
        'status' => CctvRequestStatus::Open,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    CctvRequest::factory()->create([
        'result' => CctvRequestResult::Negative,
        'status' => CctvRequestStatus::Open,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('cctv-requests.index', ['result' => 'POSITIVE']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('requests.data', 1)
        );
});

test('index sorts by column', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('cctv-requests.index', ['sort' => 'doc_number', 'direction' => 'asc']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('modules/cctv-requests/Index'));
});

test('index paginates with default 25', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $barangay = Barangay::factory()->create();

    CctvRequest::factory()->count(30)->create([
        'status' => CctvRequestStatus::Open,
        'barangay_id' => $barangay->id,
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('cctv-requests.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->has('requests.data', 25)
        );
});
