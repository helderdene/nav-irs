<?php

use App\Models\Operator;
use App\Models\User;
use App\Models\Violation;
use App\Models\WasteDisposal;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
});

it('allows admin to delete a record via policy', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $violation = Violation::factory()->create();

    $this->actingAs($admin);

    expect(Gate::allows('delete', $violation))->toBeTrue();

    $violation->delete();

    expect(Violation::find($violation->id))->toBeNull();
    $this->assertDatabaseHas('violations', [
        'id' => $violation->id,
    ]);
    $this->assertSoftDeleted('violations', ['id' => $violation->id]);
});

it('denies operator from deleting a record', function () {
    $operator = Operator::factory()->create();
    $user = User::factory()->create(['operator_id' => $operator->id]);
    $user->assignRole('operator');

    $violation = Violation::factory()->create(['operator_id' => $operator->id]);

    $this->actingAs($user);

    expect(Gate::allows('delete', $violation))->toBeFalse();
});

it('denies enforcer from deleting a record', function () {
    $user = User::factory()->create();
    $user->assignRole('enforcer');

    $violation = Violation::factory()->create();

    $this->actingAs($user);

    expect(Gate::allows('delete', $violation))->toBeFalse();
});

it('excludes soft deleted records from normal queries', function () {
    $violation = Violation::factory()->create();

    $violation->delete();

    expect(Violation::find($violation->id))->toBeNull();
    expect(Violation::withTrashed()->find($violation->id))->not->toBeNull();
});

it('applies soft delete to waste disposal model', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $wasteDisposal = WasteDisposal::factory()->create();

    $this->actingAs($admin);

    expect(Gate::allows('delete', $wasteDisposal))->toBeTrue();

    $wasteDisposal->delete();

    expect(WasteDisposal::find($wasteDisposal->id))->toBeNull();
    $this->assertSoftDeleted('waste_disposals', ['id' => $wasteDisposal->id]);
});
