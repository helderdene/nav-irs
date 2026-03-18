<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\IncidentType;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DynamicIncidentService
{
    public function __construct(
        protected DocumentNumberService $documentNumberService,
        protected TicketService $ticketService,
    ) {}

    /**
     * Store a dynamic incident with custom fields, photos, and optional ticket.
     *
     * @return array{0: Incident, 1: Ticket|null}
     */
    public function store(array $validated, IncidentType $type, User $user): array
    {
        return DB::transaction(function () use ($validated, $type, $user) {
            $docNumber = $this->documentNumberService->generateForType($type);

            $incident = Incident::create([
                'incident_type_id' => $type->id,
                'doc_number' => $docNumber,
                'date' => $validated['date'],
                'time' => $validated['time'] ?? null,
                'location' => $validated['location'],
                'barangay_id' => $validated['barangay_id'] ?? null,
                'operator_id' => $validated['operator_id'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => $user->id,
                'custom_fields' => $validated['custom_fields'] ?? [],
            ]);

            // Handle photo uploads
            foreach ($type->field_schema ?? [] as $field) {
                if ($field['type'] !== 'photo') {
                    continue;
                }

                if (isset($validated['photos'][$field['key']])) {
                    $incident->addMedia($validated['photos'][$field['key']])
                        ->withCustomProperties(['slot' => $field['key']])
                        ->toMediaCollection('photos');
                }
            }

            // Handle ticket creation
            $ticket = null;
            if (! empty($validated['source_type'])) {
                $ticket = $this->ticketService->create($incident, [
                    'source_type' => $validated['source_type'],
                    'reporter_name' => $validated['reporter_name'] ?? null,
                    'reporter_phone' => $validated['reporter_phone'] ?? null,
                ], $user);
            }

            return [$incident, $ticket];
        });
    }
}
