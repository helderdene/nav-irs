<?php

namespace App\Http\Controllers;

use App\Http\Requests\Incident\StoreIncidentRequest;
use App\Models\Barangay;
use App\Models\CctvRequest;
use App\Models\Operator;
use App\Models\User;
use App\Services\IncidentService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class IncidentController extends Controller
{
    public function __construct(
        protected IncidentService $service,
    ) {}

    public function create(): Response
    {
        /** @var User $user */
        $user = auth()->user();
        $allowedTypes = $this->getAllowedTypes($user);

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
        ]);
    }

    public function store(StoreIncidentRequest $request): RedirectResponse
    {
        $record = $this->service->store(
            $request->validated(),
            $request->user(),
        );

        return redirect()
            ->route($this->service->redirectRoute($request->incident_type))
            ->with('highlight', $record->id)
            ->with('success', 'Incident logged successfully.');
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
