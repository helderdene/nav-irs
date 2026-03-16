<?php

use App\Jobs\SendSmsJob;
use App\Models\SmsLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('operator', 'web');
    Role::findOrCreate('enforcer', 'web');
    Role::findOrCreate('viewer', 'web');

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->operator = User::factory()->create();
    $this->operator->assignRole('operator');

    $this->enforcer = User::factory()->create();
    $this->enforcer->assignRole('enforcer');

    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('viewer');
});

test('operator can POST send-sms and job is dispatched', function () {
    Queue::fake();

    $ticket = Ticket::factory()->withReporter()->create();

    $response = $this->actingAs($this->operator)->post("/tickets/{$ticket->id}/send-sms");

    $response->assertRedirect();
    $response->assertSessionHas('success', 'SMS notification queued');

    Queue::assertPushed(SendSmsJob::class);

    expect(SmsLog::where('ticket_id', $ticket->id)->count())->toBe(1);
});

test('admin can POST send-sms', function () {
    Queue::fake();

    $ticket = Ticket::factory()->withReporter()->create();

    $response = $this->actingAs($this->admin)->post("/tickets/{$ticket->id}/send-sms");

    $response->assertRedirect();
    $response->assertSessionHas('success', 'SMS notification queued');

    Queue::assertPushed(SendSmsJob::class);
});

test('enforcer POST send-sms returns 403', function () {
    $ticket = Ticket::factory()->withReporter()->create();

    $response = $this->actingAs($this->enforcer)->post("/tickets/{$ticket->id}/send-sms");

    $response->assertForbidden();
});

test('viewer POST send-sms returns 403', function () {
    $ticket = Ticket::factory()->withReporter()->create();

    $response = $this->actingAs($this->viewer)->post("/tickets/{$ticket->id}/send-sms");

    $response->assertForbidden();
});

test('POST send-sms when reporter_phone is null returns error', function () {
    Queue::fake();

    $ticket = Ticket::factory()->create(['reporter_phone' => null]);

    $response = $this->actingAs($this->operator)->post("/tickets/{$ticket->id}/send-sms");

    $response->assertRedirect();
    $response->assertSessionHas('error', 'No reporter phone number available.');

    Queue::assertNotPushed(SendSmsJob::class);
});

test('SMS message contains ticket tracking number and status', function () {
    Queue::fake();

    $ticket = Ticket::factory()->withReporter()->create();

    $this->actingAs($this->operator)->post("/tickets/{$ticket->id}/send-sms");

    $log = SmsLog::where('ticket_id', $ticket->id)->first();

    expect($log->message)->toContain($ticket->tracking_number)
        ->and($log->message)->toContain('cctv.navotas.gov.ph/track');
});
