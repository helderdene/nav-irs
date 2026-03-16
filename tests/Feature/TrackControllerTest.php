<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;

// --- show() tests ---

test('guest can GET /track and receives 200 with Track component', function () {
    $response = $this->get('/track');

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('Track')
        ->missing('ticket')
    );
});

// --- lookup() tests ---

test('POST /track with valid existing tracking code returns ticket with exactly 5 safe fields', function () {
    $ticket = Ticket::factory()->create([
        'tracking_number' => 'NVT-ABC123',
        'status' => TicketStatus::Open,
        'ticketable_type' => 'violation',
    ]);

    $response = $this->post('/track', ['code' => 'ABC123']);

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('Track')
        ->has('ticket', fn ($ticket) => $ticket
            ->has('tracking_number')
            ->has('status')
            ->has('incident_type_label')
            ->has('created_at')
            ->has('updated_at')
            ->count(5)
        )
    );
});

test('POST /track with valid-but-nonexistent code returns generic error', function () {
    $response = $this->post('/track', ['code' => 'ZZZZZZ']);

    $response->assertRedirect();
    $response->assertSessionHasErrors([
        'code' => 'No report found with this tracking number. Please check and try again.',
    ]);
});

test('POST /track with invalid format returns same generic error message', function () {
    $response = $this->post('/track', ['code' => 'AB']);

    $response->assertRedirect();
    $response->assertSessionHasErrors('code');

    $response = $this->post('/track', ['code' => 'ABC12!']);

    $response->assertRedirect();
    $response->assertSessionHasErrors('code');
});

test('public ticket response does NOT contain PII or internal data', function () {
    $ticket = Ticket::factory()->withReporter()->create([
        'tracking_number' => 'NVT-TSTPII',
        'resolution_notes' => 'Some internal notes',
    ]);

    $response = $this->post('/track', ['code' => 'TSTPII']);

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('Track')
        ->has('ticket', fn ($ticket) => $ticket
            ->hasAll(['tracking_number', 'status', 'incident_type_label', 'created_at', 'updated_at'])
            ->missingAll([
                'reporter_name',
                'reporter_phone',
                'department',
                'department_id',
                'resolution_notes',
                'created_by',
                'creator',
                'ticketable_id',
                'source_type',
                'timeline',
                'assigned_at',
                'resolved_at',
                'closed_at',
            ])
            ->count(5)
        )
    );
});

test('POST /track is rate-limited and 11th request returns 429', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->post('/track', ['code' => 'AAAAAA']);
    }

    $response = $this->post('/track', ['code' => 'AAAAAA']);

    $response->assertStatus(429);
});

test('POST /track with lowercase code still finds the ticket via case-insensitive lookup', function () {
    Ticket::factory()->create([
        'tracking_number' => 'NVT-XYZ789',
        'status' => TicketStatus::Assigned,
        'ticketable_type' => 'cctv_request',
    ]);

    $response = $this->post('/track', ['code' => 'xyz789']);

    $response->assertSuccessful();
    $response->assertInertia(fn ($page) => $page
        ->component('Track')
        ->has('ticket', fn ($ticket) => $ticket
            ->where('tracking_number', 'NVT-XYZ789')
            ->where('status', 'assigned')
            ->where('incident_type_label', 'CCTV Request')
            ->etc()
        )
    );
});
