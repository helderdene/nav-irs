<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Exports\TicketExport;
use App\Http\Requests\Ticket\AssignTicketRequest;
use App\Http\Requests\Ticket\TransitionTicketRequest;
use App\Models\Department;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TicketController extends Controller
{
    /**
     * Valid columns for sorting.
     *
     * @var list<string>
     */
    private const SORTABLE_COLUMNS = [
        'tracking_number',
        'status',
        'created_at',
    ];

    private const INCIDENT_TYPE_LABELS = [
        'cctv_request' => 'CCTV Request',
        'violation' => 'Violation',
        'accident' => 'Accident',
        'apprehension' => 'Apprehension',
        'waste_disposal' => 'Waste Disposal',
        'electrical_incident' => 'Electrical Incident',
    ];

    public function __construct(
        public TicketService $ticketService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->only(['search', 'status', 'department_id', 'date_from', 'date_to', 'incident_type']);

        $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
            ? $request->input('sort')
            : 'created_at';

        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = min((int) $request->input('per_page', 25), 100);

        $isEnforcer = $user->hasRole('enforcer');
        $enforcerNoDepartment = $isEnforcer && $user->department_id === null;

        $tickets = Ticket::query()
            ->with(['department:id,name,abbreviation', 'ticketable', 'creator:id,name'])
            ->when($isEnforcer && $enforcerNoDepartment, fn ($q) => $q->whereRaw('1 = 0'))
            ->when($isEnforcer && ! $enforcerNoDepartment, fn ($q) => $q->where('department_id', $user->department_id))
            ->when($filters['search'] ?? null, fn ($q, $s) => $q->where('tracking_number', 'like', "%{$s}%"))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['department_id'] ?? null, fn ($q, $d) => $q->where('department_id', $d))
            ->when($filters['date_from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['date_to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($filters['incident_type'] ?? null, fn ($q, $t) => $q->where('ticketable_type', $t))
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString()
            ->through(function (Ticket $ticket) use ($user) {
                $canSeePhone = $user->hasAnyRole(['admin', 'operator']);

                return [
                    'id' => $ticket->id,
                    'tracking_number' => $ticket->tracking_number,
                    'status' => $ticket->status->value,
                    'incident_type_label' => self::INCIDENT_TYPE_LABELS[$ticket->ticketable_type] ?? ucwords(str_replace('_', ' ', $ticket->ticketable_type)),
                    'ticketable_type' => $ticket->ticketable_type,
                    'ticketable_id' => $ticket->ticketable_id,
                    'department' => $ticket->department ? [
                        'id' => $ticket->department->id,
                        'name' => $ticket->department->name,
                        'abbreviation' => $ticket->department->abbreviation,
                    ] : null,
                    'reporter_name' => $ticket->reporter_name,
                    'reporter_phone' => $canSeePhone ? $ticket->reporter_phone : null,
                    'source_type' => $ticket->source_type?->value,
                    'created_at' => $ticket->created_at?->toISOString(),
                ];
            });

        $canSeePhone = $user->hasAnyRole(['admin', 'operator']);

        return Inertia::render('tickets/Index', [
            'tickets' => $tickets,
            'filters' => $filters,
            'canSeePhone' => $canSeePhone,
            'departments' => Department::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'statuses' => collect(TicketStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => ucwords(str_replace('_', ' ', $s->value))]),
            'incidentTypes' => $this->getIncidentTypeOptions(),
            'enforcerNoDepartment' => $enforcerNoDepartment,
        ]);
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        $user = $request->user();

        if ($user->hasRole('enforcer') && $ticket->department_id !== $user->department_id) {
            abort(403);
        }

        $ticket->load(['statusHistory.changedBy', 'department', 'ticketable', 'creator']);

        $canSeePhone = $user->hasAnyRole(['admin', 'operator']);

        $timeline = $ticket->statusHistory
            ->sortBy('created_at')
            ->values()
            ->map(fn ($entry) => [
                'id' => $entry->id,
                'from_status' => $entry->from_status,
                'to_status' => $entry->to_status,
                'note' => $entry->note,
                'changed_by_name' => $entry->changedBy?->name ?? 'System',
                'created_at' => $entry->created_at?->toISOString(),
            ]);

        $ticketData = [
            'id' => $ticket->id,
            'tracking_number' => $ticket->tracking_number,
            'status' => $ticket->status->value,
            'incident_type_label' => self::INCIDENT_TYPE_LABELS[$ticket->ticketable_type] ?? ucwords(str_replace('_', ' ', $ticket->ticketable_type)),
            'ticketable_type' => $ticket->ticketable_type,
            'ticketable_id' => $ticket->ticketable_id,
            'department' => $ticket->department ? [
                'id' => $ticket->department->id,
                'name' => $ticket->department->name,
                'abbreviation' => $ticket->department->abbreviation,
            ] : null,
            'reporter_name' => $ticket->reporter_name,
            'reporter_phone' => $canSeePhone ? $ticket->reporter_phone : null,
            'source_type' => $ticket->source_type?->value,
            'resolution_notes' => $ticket->resolution_notes,
            'assigned_at' => $ticket->assigned_at?->toISOString(),
            'resolved_at' => $ticket->resolved_at?->toISOString(),
            'closed_at' => $ticket->closed_at?->toISOString(),
            'creator' => $ticket->creator ? [
                'id' => $ticket->creator->id,
                'name' => $ticket->creator->name,
            ] : null,
            'created_at' => $ticket->created_at?->toISOString(),
            'updated_at' => $ticket->updated_at?->toISOString(),
            'timeline' => $timeline,
        ];

        return Inertia::render('tickets/Show', [
            'ticket' => $ticketData,
            'canSeePhone' => $canSeePhone,
            'canAssign' => $user->hasAnyRole(['admin', 'operator']),
            'canTransition' => ! $user->hasRole('viewer'),
            'currentUserRole' => $user->roles->first()?->name,
            'departments' => Department::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
        ]);
    }

    public function assign(AssignTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $department = Department::findOrFail($request->validated('department_id'));

        $this->ticketService->assignDepartment($ticket, $department, $request->user());

        return back()->with('success', "Ticket assigned to {$department->name}.");
    }

    public function transition(TransitionTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $newStatus = TicketStatus::from($request->validated('status'));

        $this->ticketService->transition($ticket, $newStatus, $request->user(), $request->input('note'));

        $label = ucwords(str_replace('_', ' ', $newStatus->value));

        return back()->with('success', "Ticket status updated to {$label}.");
    }

    public function export(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        $filters = $request->only(['search', 'status', 'department_id', 'date_from', 'date_to', 'incident_type']);

        $enforcerDeptId = $user->hasRole('enforcer') ? $user->department_id : null;

        $filename = 'tickets-'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(new TicketExport($filters, $enforcerDeptId), $filename);
    }

    /**
     * Get incident type options for filter dropdown.
     *
     * @return list<array{value: string, label: string}>
     */
    private function getIncidentTypeOptions(): array
    {
        return collect(self::INCIDENT_TYPE_LABELS)
            ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }
}
