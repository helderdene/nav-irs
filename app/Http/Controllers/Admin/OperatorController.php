<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Shift;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOperatorRequest;
use App\Http\Requests\Admin\UpdateOperatorRequest;
use App\Models\Operator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OperatorController extends Controller
{
    /**
     * Valid columns for sorting.
     *
     * @var list<string>
     */
    private const SORTABLE_COLUMNS = [
        'name',
        'badge_number',
        'team',
        'is_active',
        'created_at',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'team', 'shift', 'is_active']);

        $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
            ? $request->input('sort')
            : 'name';

        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = min((int) $request->input('per_page', 25), 100);

        $operators = Operator::query()
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->when($filters['team'] ?? null, fn ($q, $team) => $q->where('team', $team))
            ->when($filters['shift'] ?? null, fn ($q, $shift) => $q->where('shift', $shift))
            ->when(isset($filters['is_active']) && $filters['is_active'] !== '', fn ($q) => $q->where('is_active', $filters['is_active']))
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('admin/operators/Index', [
            'operators' => $operators,
            'filters' => $filters,
            'shifts' => array_column(Shift::cases(), 'value'),
            'teams' => Operator::query()->select('team')->distinct()->orderBy('team')->pluck('team'),
        ]);
    }

    public function store(StoreOperatorRequest $request): RedirectResponse
    {
        Operator::query()->create($request->validated());

        return back()->with('success', 'Operator created successfully.');
    }

    public function update(UpdateOperatorRequest $request, Operator $operator): RedirectResponse
    {
        $operator->update($request->validated());

        return back()->with('success', 'Operator updated successfully.');
    }

    public function destroy(Operator $operator): RedirectResponse
    {
        $operator->delete();

        return back()->with('success', 'Operator deleted successfully.');
    }
}
