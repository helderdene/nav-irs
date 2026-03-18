<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Exports\TicketExport;
use App\Http\Requests\Ticket\AssignTicketRequest;
use App\Http\Requests\Ticket\SendSmsRequest;
use App\Http\Requests\Ticket\TransitionTicketRequest;
use App\Models\Department;
use App\Models\Incident;
use App\Models\IncidentType;
use App\Models\Ticket;
use App\Services\SmsService;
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
            ->when($filters['incident_type'] ?? null, function ($q, $slug) {
                $incidentType = IncidentType::query()->where('slug', $slug)->first();
                if ($incidentType) {
                    $q->whereHasMorph('ticketable', [Incident::class], fn ($sub) => $sub->where('incident_type_id', $incidentType->id));
                } else {
                    $q->where('ticketable_type', $slug);
                }
            })
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        $tickets->loadMorph('ticketable', [
            Incident::class => ['incidentType:id,name'],
        ]);

        $tickets->through(function (Ticket $ticket) use ($user) {
            $canSeePhone = $user->hasAnyRole(['admin', 'operator']);

            return [
                'id' => $ticket->id,
                'tracking_number' => $ticket->tracking_number,
                'status' => $ticket->status->value,
                'incident_type_label' => $this->resolveIncidentTypeLabel($ticket),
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
        $ticket->loadMorph('ticketable', [
            Incident::class => ['incidentType:id,name'],
        ]);

        $canSeePhone = $user->hasAnyRole(['admin', 'operator']);
        $canSendSms = $user->hasAnyRole(['admin', 'operator']);

        $smsLogs = [];
        if ($canSendSms) {
            $smsLogs = $ticket->smsLogs()
                ->select(['id', 'ticket_id', 'status', 'message', 'phone', 'error_message', 'sent_at', 'created_at'])
                ->latest()
                ->get()
                ->map(fn ($log) => [
                    'id' => $log->id,
                    'status' => $log->status,
                    'message' => $log->message,
                    'phone' => $log->phone,
                    'error_message' => $log->error_message,
                    'sent_at' => $log->sent_at?->toISOString(),
                    'created_at' => $log->created_at?->toISOString(),
                ]);
        }

        $smsMessagePreview = '';
        if ($canSendSms && $ticket->reporter_phone) {
            $statusLabel = ucwords(str_replace('_', ' ', $ticket->status->value));
            $smsMessagePreview = "Your report {$ticket->tracking_number} has been updated to: {$statusLabel}. Track your report at: cctv.navotas.gov.ph/track — Navotas CCTV Division";
        }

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
            'incident_type_label' => $this->resolveIncidentTypeLabel($ticket),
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
            'canSendSms' => $canSendSms,
            'smsLogs' => $smsLogs,
            'smsMessagePreview' => $smsMessagePreview,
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

    public function sendSms(SendSmsRequest $request, Ticket $ticket, SmsService $smsService): RedirectResponse
    {
        if (! $ticket->reporter_phone) {
            return back()->with('error', 'No reporter phone number available.');
        }

        $status = ucwords(str_replace('_', ' ', $ticket->status->value));
        $message = "Your report {$ticket->tracking_number} has been updated to: {$status}. Track your report at: cctv.navotas.gov.ph/track — Navotas CCTV Division";

        $smsService->send($ticket, $ticket->reporter_phone, $message);

        return back()->with('success', 'SMS notification queued');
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
     * Get incident type options for filter dropdown from database.
     *
     * @return list<array{value: string, label: string}>
     */
    private function getIncidentTypeOptions(): array
    {
        return IncidentType::query()
            ->active()
            ->ordered()
            ->get(['id', 'name', 'slug'])
            ->map(fn (IncidentType $type) => [
                'value' => $type->slug,
                'label' => $type->name,
            ])
            ->all();
    }

    /**
     * Resolve the incident type label for a ticket from the ticketable relationship.
     */
    private function resolveIncidentTypeLabel(Ticket $ticket): string
    {
        if ($ticket->ticketable instanceof Incident) {
            return $ticket->ticketable->incidentType?->name ?? 'Unknown Type';
        }

        return ucwords(str_replace('_', ' ', $ticket->ticketable_type));
    }
}
