<?php

namespace App\Http\Controllers;

use App\Enums\TicketSourceType;
use App\Http\Requests\Incident\StoreDynamicIncidentRequest;
use App\Models\Barangay;
use App\Models\IncidentCategory;
use App\Models\IncidentType;
use App\Models\Operator;
use App\Models\User;
use App\Services\DynamicIncidentService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class IncidentController extends Controller
{
    public function __construct(
        protected DynamicIncidentService $dynamicService,
    ) {}

    public function create(): Response
    {
        /** @var User $user */
        $user = auth()->user();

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
}
