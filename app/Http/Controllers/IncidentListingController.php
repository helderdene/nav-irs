<?php

namespace App\Http\Controllers;

use App\Http\Requests\Incident\ListIncidentsRequest;
use App\Models\Barangay;
use App\Models\Incident;
use App\Models\IncidentType;
use App\Models\Operator;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IncidentListingController extends Controller
{
    /**
     * Valid columns for sorting.
     *
     * @var list<string>
     */
    private const SORTABLE_COLUMNS = ['doc_number', 'date', 'location'];

    public function index(ListIncidentsRequest $request, IncidentType $incidentType): Response
    {
        $userRoles = $request->user()->getRoleNames()->toArray();
        $allowedRoles = $incidentType->allowed_roles ?? [];

        abort_unless(count(array_intersect($userRoles, $allowedRoles)) > 0, 403);

        $filters = $request->only(['date_from', 'date_to', 'barangay_id', 'operator_id', 'search']);

        $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
            ? $request->input('sort')
            : 'date';

        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = min((int) $request->input('per_page', 15), 100);

        $incidents = Incident::query()
            ->where('incident_type_id', $incidentType->id)
            ->filtered($filters)
            ->with(['barangay:id,name', 'operator:id,name', 'media'])
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        $incidents->through(function (Incident $incident) {
            $photoUrls = [];

            foreach ($incident->getMedia('photos') as $media) {
                $slot = $media->getCustomProperty('slot');

                if ($slot) {
                    $photoUrls[$slot] = $media->getUrl();
                }
            }

            $incident->photo_urls = $photoUrls;
            $incident->ticket_info = $incident->tickets()->latest()->first(['id', 'tracking_number', 'status', 'department_id']);

            return $incident;
        });

        $displayFields = collect($incidentType->field_schema)
            ->filter(fn (array $field) => $field['type'] !== 'photo')
            ->sortBy('sort_order')
            ->take(4)
            ->values();

        return Inertia::render('incidents/TypeIndex', [
            'incidents' => $incidents,
            'incidentType' => $incidentType,
            'displayFields' => $displayFields,
            'filters' => $filters,
            'barangays' => Barangay::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'operators' => Operator::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, IncidentType $incidentType, Incident $incident): JsonResponse
    {
        $userRoles = $request->user()->getRoleNames()->toArray();
        $allowedRoles = $incidentType->allowed_roles ?? [];

        abort_unless(count(array_intersect($userRoles, $allowedRoles)) > 0, 403);

        $incident->load(['barangay:id,name', 'operator:id,name', 'creator:id,name', 'media', 'tickets' => fn ($q) => $q->latest()->with('department:id,name')]);

        $photoUrls = [];

        foreach ($incident->getMedia('photos') as $media) {
            $slot = $media->getCustomProperty('slot');

            if ($slot) {
                $photoUrls[$slot] = $media->getUrl();
            }
        }

        return response()->json([
            ...$incident->toArray(),
            'photo_urls' => $photoUrls,
        ]);
    }

    public function createTicket(Request $request, Incident $incident, TicketService $ticketService): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        abort_if($incident->tickets()->exists(), 409, 'Incident already has a ticket.');

        $validated = $request->validate([
            'source_type' => ['required', 'string', 'in:cctv,public,responder,barangay'],
            'reporter_name' => ['nullable', 'string', 'max:255'],
            'reporter_phone' => ['nullable', 'string', 'max:20'],
        ]);

        $ticket = $ticketService->create($incident, $validated, $request->user());

        return redirect()->route('tickets.show', $ticket)->with('success', "Ticket {$ticket->tracking_number} created.");
    }

    public function destroy(Request $request, Incident $incident): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);

        $incident->delete();

        return back()->with('success', 'Incident deleted.');
    }
}
