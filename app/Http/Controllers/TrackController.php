<?php

namespace App\Http\Controllers;

use App\Http\Requests\Track\TrackTicketRequest;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TrackController extends Controller
{
    private const INCIDENT_TYPE_LABELS = [
        'cctv_request' => 'CCTV Request',
        'violation' => 'Violation',
        'accident' => 'Accident',
        'apprehension' => 'Apprehension',
        'waste_disposal' => 'Waste Disposal',
        'electrical_incident' => 'Electrical Incident',
    ];

    public function show(): Response
    {
        return Inertia::render('Track');
    }

    public function lookup(TrackTicketRequest $request): Response|RedirectResponse
    {
        $trackingNumber = 'NVT-'.strtoupper($request->validated('code'));

        $ticket = Ticket::query()
            ->where('tracking_number', $trackingNumber)
            ->first();

        if (! $ticket) {
            return back()->withErrors([
                'code' => 'No report found with this tracking number. Please check and try again.',
            ]);
        }

        return Inertia::render('Track', [
            'ticket' => [
                'tracking_number' => $ticket->tracking_number,
                'status' => $ticket->status->value,
                'incident_type_label' => self::INCIDENT_TYPE_LABELS[$ticket->ticketable_type] ?? ucwords(str_replace('_', ' ', $ticket->ticketable_type)),
                'created_at' => $ticket->created_at?->toISOString(),
                'updated_at' => $ticket->updated_at?->toISOString(),
            ],
        ]);
    }
}
