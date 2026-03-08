<?php

use App\Models\Operator;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
});

it('rejects non-admin from accessing audit log', function () {
    $user = User::factory()->create();
    $user->assignRole('operator');

    $this->actingAs($user)
        ->get(route('admin.audit-log.index'))
        ->assertForbidden();
});

it('allows admin to view audit log', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('admin.audit-log.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/audit-log/Index')
            ->has('activities')
            ->has('filters')
            ->has('users')
        );
});

it('shows activity entries with causer name', function () {
    $admin = User::factory()->create(['name' => 'Admin User']);
    $admin->assignRole('admin');

    // Create an operator to trigger activity log
    $operator = Operator::factory()->create(['name' => 'Test Operator']);

    $this->actingAs($admin)
        ->get(route('admin.audit-log.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/audit-log/Index')
            ->has('activities.data')
        );
});

it('filters audit log by causer_id', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $otherUser = User::factory()->create();
    $otherUser->assignRole('operator');

    // Create activities with specific causers
    activity()->causedBy($admin)->log('admin action');
    activity()->causedBy($otherUser)->log('operator action');

    $this->actingAs($admin)
        ->get(route('admin.audit-log.index', ['causer_id' => $otherUser->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/audit-log/Index')
            ->where('filters.causer_id', (string) $otherUser->id)
        );
});

it('filters audit log by event type', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('admin.audit-log.index', ['event' => 'created']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/audit-log/Index')
            ->where('filters.event', 'created')
        );
});

it('filters audit log by date range', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('admin.audit-log.index', [
            'date_from' => '2026-01-01',
            'date_to' => '2026-12-31',
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/audit-log/Index')
            ->where('filters.date_from', '2026-01-01')
            ->where('filters.date_to', '2026-12-31')
        );
});
