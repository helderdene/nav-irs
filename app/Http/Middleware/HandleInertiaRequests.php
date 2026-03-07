<?php

namespace App\Http\Middleware;

use App\Models\Accident;
use App\Models\Apprehension;
use App\Models\CctvRequest;
use App\Models\ElectricalIncident;
use App\Models\Violation;
use App\Models\WasteDisposal;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'roles' => $request->user()?->getRoleNames() ?? [],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'highlight' => fn () => $request->session()->get('highlight'),
            ],
            'moduleCounts' => fn () => $request->user() ? [
                'cctvRequests' => CctvRequest::count(),
                'violationsWithOvr' => Violation::where('has_ovr', true)->count(),
                'violationsWithoutOvr' => Violation::where('has_ovr', false)->count(),
                'accidents' => Accident::count(),
                'apprehensions' => Apprehension::count(),
                'wasteDisposals' => WasteDisposal::count(),
                'electricalIncidents' => ElectricalIncident::count(),
            ] : null,
        ];
    }
}
