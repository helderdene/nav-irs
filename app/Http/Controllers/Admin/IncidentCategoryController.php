<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreIncidentCategoryRequest;
use App\Http\Requests\Admin\UpdateIncidentCategoryRequest;
use App\Models\IncidentCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IncidentCategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $categories = IncidentCategory::query()
            ->ordered()
            ->with(['incidentTypes' => fn ($q) => $q->ordered()])
            ->get();

        return Inertia::render('admin/incident-types/Index', [
            'categories' => $categories,
            'roles' => ['admin', 'operator', 'enforcer', 'viewer'],
        ]);
    }

    public function store(StoreIncidentCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['sort_order'] = (IncidentCategory::query()->max('sort_order') ?? 0) + 1;

        IncidentCategory::query()->create($validated);

        return back()->with('success', 'Category created successfully.');
    }

    public function update(UpdateIncidentCategoryRequest $request, IncidentCategory $category): RedirectResponse
    {
        $category->update($request->validated());

        return back()->with('success', 'Category updated successfully.');
    }

    public function destroy(IncidentCategory $category): RedirectResponse
    {
        if ($category->incidentTypes()->exists()) {
            return back()->with('error', 'Cannot delete -- move or remove types first.');
        }

        $category->delete();

        return back()->with('success', 'Category deleted successfully.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'integer', 'exists:incident_categories,id'],
        ]);

        foreach ($validated['ids'] as $index => $id) {
            IncidentCategory::where('id', $id)->update(['sort_order' => $index]);
        }

        return back()->with('success', 'Order saved.');
    }
}
