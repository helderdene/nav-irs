<?php

namespace App\Services;

use App\Enums\CctvRequestResult;
use App\Enums\CctvRequestStatus;
use App\Enums\TicketStatus;
use App\Enums\ViolationOutcome;
use App\Models\CctvRequest;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function __construct(
        protected TrackingNumberService $trackingNumberService,
    ) {}

    /**
     * Create a ticket linked to an incident model.
     */
    public function create(Model $incident, array $data, User $actor): Ticket
    {
        return DB::transaction(function () use ($incident, $data, $actor) {
            $ticket = Ticket::create([
                'tracking_number' => $this->trackingNumberService->generate(),
                'ticketable_type' => $incident->getMorphClass(),
                'ticketable_id' => $incident->getKey(),
                'reporter_name' => $data['reporter_name'] ?? null,
                'reporter_phone' => $data['reporter_phone'] ?? null,
                'source_type' => $data['source_type'],
                'status' => TicketStatus::Open,
                'created_by' => $actor->id,
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'from_status' => null,
                'to_status' => TicketStatus::Open->value,
                'note' => 'Ticket created',
                'changed_by' => $actor->id,
            ]);

            return $ticket;
        });
    }

    /**
     * Transition a ticket to a new status with validation.
     *
     * @throws ValidationException
     */
    public function transition(Ticket $ticket, TicketStatus $newStatus, User $actor, ?string $note = null): Ticket
    {
        if (! $ticket->status->canTransitionTo($newStatus)) {
            throw ValidationException::withMessages([
                'status' => "Cannot transition from {$ticket->status->value} to {$newStatus->value}.",
            ]);
        }

        if ($newStatus === TicketStatus::Resolved && empty($note)) {
            throw ValidationException::withMessages([
                'note' => 'Resolution notes are required when resolving a ticket.',
            ]);
        }

        return DB::transaction(function () use ($ticket, $newStatus, $actor, $note) {
            $oldStatus = $ticket->status;

            $updateData = ['status' => $newStatus];

            match ($newStatus) {
                TicketStatus::Assigned => $updateData['assigned_at'] = now(),
                TicketStatus::Resolved => $updateData += ['resolved_at' => now(), 'resolution_notes' => $note],
                TicketStatus::Closed => $updateData['closed_at'] = now(),
                default => null,
            };

            $ticket->update($updateData);

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id,
                'from_status' => $oldStatus->value,
                'to_status' => $newStatus->value,
                'note' => $note,
                'changed_by' => $actor->id,
            ]);

            $this->syncIncidentStatus($ticket, $newStatus, $actor);

            return $ticket->fresh();
        });
    }

    /**
     * Sync ticket status change to the linked incident record.
     */
    private function syncIncidentStatus(Ticket $ticket, TicketStatus $newStatus, User $actor): void
    {
        $incident = $ticket->ticketable;

        if (! $incident) {
            return;
        }

        $statusLabel = ucwords(str_replace('_', ' ', $newStatus->value));
        $timestamp = now()->format('M d, Y g:i A');
        $noteEntry = "[Ticket {$ticket->tracking_number}] Status changed to {$statusLabel} by {$actor->name} on {$timestamp}.";

        // Update status/outcome/result fields for models that have one (only on Resolved)
        if ($newStatus === TicketStatus::Resolved) {
            if ($incident instanceof CctvRequest) {
                $incident->status = CctvRequestStatus::Closed;
                $incident->result = CctvRequestResult::Positive;
            } elseif ($incident instanceof Violation) {
                $incident->outcome = ViolationOutcome::Resolved;
            }
        }

        // Append note to the incident's notes/remarks field
        $notesField = $incident instanceof CctvRequest ? 'remarks' : 'notes';
        $existing = $incident->{$notesField};
        $incident->{$notesField} = $existing
            ? $existing."\n".$noteEntry
            : $noteEntry;

        $incident->save();
    }

    /**
     * Assign a ticket to a department (auto-transitions Open -> Assigned).
     */
    public function assignDepartment(Ticket $ticket, Department $department, User $actor): Ticket
    {
        $ticket->update(['department_id' => $department->id]);

        if ($ticket->status === TicketStatus::Open) {
            return $this->transition($ticket, TicketStatus::Assigned, $actor, 'Assigned to '.$department->name);
        }

        return $ticket->fresh();
    }
}
