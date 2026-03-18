<?php

namespace App\Http\Controllers;

use App\Enums\TicketSourceType;
use App\Http\Requests\Incident\StoreDynamicIncidentRequest;
use App\Http\Requests\Incident\StoreIncidentRequest;
use App\Models\Apprehension;
use App\Models\Barangay;
use App\Models\CctvRequest;
use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Models\Operator;
use App\Models\User;
use App\Models\Violation;
use App\Services\DynamicIncidentService;
use App\Services\IncidentService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class IncidentController extends Controller
{
    public function __construct(
        protected IncidentService $service,
        protected DynamicIncidentService $dynamicService,
    ) {}

    public function create(): Response
    {
        /** @var User $user */
        $user = auth()->user();
        $allowedTypes = $this->getAllowedTypes($user);

        $enforcerNames = $user->hasRole('admin')
            ? User::role('enforcer')->where('is_active', true)->pluck('name')
                ->merge(Violation::query()->whereNotNull('enforcer_name')->distinct()->pluck('enforcer_name'))
                ->merge(Apprehension::query()->whereNotNull('ctpmo_name')->distinct()->pluck('ctpmo_name'))
                ->unique()
                ->sort()
                ->values()
            : [];

        return Inertia::render('incidents/Create', [
            'operators' => Operator::query()
                ->where('is_active', true)
                ->select(['id', 'name', 'team'])
                ->orderBy('name')
                ->get(),
            'barangays' => Barangay::query()
                ->where('is_active', true)
                ->select(['id', 'name'])
                ->orderBy('name')
                ->get(),
            'docNumbers' => $this->service->preGenerateDocNumbers($allowedTypes),
            'allowedTypes' => $allowedTypes,
            'caseTypes' => CctvRequest::CASE_TYPES,
            'enforcerNames' => $enforcerNames,
            'sourceTypeOptions' => collect(TicketSourceType::cases())->map(fn ($case) => [
                'value' => $case->value,
                'label' => $case->label(),
            ])->all(),
            'categories' => IncidentCategory::query()
                ->ordered()
                ->withActiveTypes()
                ->get()
                ->map(function (IncidentCategory $category) use ($user) {
                    $category->setRelation(
                        'incidentTypes',
                        $category->incidentTypes->filter(function (IncidentType $type) use ($user) {
                            $allowedRoles = $type->allowed_roles ?? [];

                            return count(array_intersect($user->getRoleNames()->toArray(), $allowedRoles)) > 0;
                        })->values()
                    );

                    return $category;
                })
                ->filter(fn ($cat) => $cat->incidentTypes->isNotEmpty())
                ->values(),
        ]);
    }

    public function store(StoreIncidentRequest $request): RedirectResponse
    {
        [$record, $ticket] = $this->service->store(
            $request->validated(),
            $request->user(),
        );

        $message = 'Incident logged successfully.';
        if ($ticket) {
            $message .= " Ticket {$ticket->tracking_number} created.";
        }

        return redirect()
            ->route($this->service->redirectRoute($request->incident_type))
            ->with('highlight', $record->id)
            ->with('success', $message);
    }

    public function storeDynamic(StoreDynamicIncidentRequest $request): RedirectResponse
    {
        $type = IncidentType::findOrFail($request->incident_type_id);

        [$incident, $ticket] = $this->dynamicService->store(
            $request->validated(),
            $type,
            $request->user(),
        );

        $message = 'Incident logged successfully.';
        if ($ticket) {
            $message .= " Ticket {$ticket->tracking_number} created.";
        }

        return redirect()->route('dashboard')->with('success', $message);
    }

    /**
     * Get the allowed incident types based on user role.
     *
     * @return list<string>
     */
    protected function getAllowedTypes(User $user): array
    {
        if ($user->hasRole('enforcer')) {
            return ['vio-ovr', 'vio-no-ovr', 'apprehension'];
        }

        return ['request', 'vio-ovr', 'vio-no-ovr', 'accident', 'apprehension', 'waste', 'electrical'];
    }
}
