<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBarangayRequest;
use App\Http\Requests\Admin\UpdateBarangayRequest;
use App\Models\Barangay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BarangayController extends Controller
{
    /**
     * Valid columns for sorting.
     *
     * @var list<string>
     */
    private const SORTABLE_COLUMNS = [
        'name',
        'captain_name',
        'zone',
        'is_active',
        'created_at',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'zone']);

        $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
            ? $request->input('sort')
            : 'name';

        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = min((int) $request->input('per_page', 25), 100);

        $barangays = Barangay::query()
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->when($filters['zone'] ?? null, fn ($q, $zone) => $q->where('zone', $zone))
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('admin/barangays/Index', [
            'barangays' => $barangays,
            'filters' => $filters,
            'zones' => Barangay::query()->whereNotNull('zone')->select('zone')->distinct()->orderBy('zone')->pluck('zone'),
        ]);
    }

    public function store(StoreBarangayRequest $request): RedirectResponse
    {
        Barangay::query()->create($request->validated());

        return back()->with('success', 'Barangay created successfully.');
    }

    public function update(UpdateBarangayRequest $request, Barangay $barangay): RedirectResponse
    {
        $barangay->update($request->validated());

        return back()->with('success', 'Barangay updated successfully.');
    }

    public function destroy(Barangay $barangay): RedirectResponse
    {
        $barangay->delete();

        return back()->with('success', 'Barangay deleted successfully.');
    }
}
