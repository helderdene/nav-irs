<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreIncidentTypeRequest;
use App\Http\Requests\Admin\UpdateFieldSchemaRequest;
use App\Http\Requests\Admin\UpdateIncidentTypeRequest;
use App\Models\IncidentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IncidentTypeController extends Controller
{
    public function store(StoreIncidentTypeRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['sort_order'] = (IncidentType::where('incident_category_id', $validated['incident_category_id'])->max('sort_order') ?? 0) + 1;
        $validated['field_schema'] = $validated['field_schema'] ?? [];
        $validated['is_active'] = $validated['is_active'] ?? true;

        IncidentType::query()->create($validated);

        return back()->with('success', 'Incident type created successfully.');
    }

    public function update(UpdateIncidentTypeRequest $request, IncidentType $incidentType): RedirectResponse
    {
        $incidentType->update($request->validated());

        return back()->with('success', 'Incident type updated successfully.');
    }

    public function toggleActive(IncidentType $incidentType): RedirectResponse
    {
        $incidentType->update(['is_active' => ! $incidentType->is_active]);

        $status = $incidentType->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "\"{$incidentType->name}\" {$status}.");
    }

    public function clone(IncidentType $incidentType): RedirectResponse
    {
        $maxSortOrder = IncidentType::where('incident_category_id', $incidentType->incident_category_id)
            ->max('sort_order') ?? 0;

        IncidentType::query()->create([
            'name' => "Copy of {$incidentType->name}",
            'description' => $incidentType->description,
            'icon' => $incidentType->icon,
            'incident_category_id' => $incidentType->incident_category_id,
            'sort_order' => $maxSortOrder + 1,
            'is_active' => true,
            'allowed_roles' => json_decode(json_encode($incidentType->allowed_roles), true),
            'field_schema' => json_decode(json_encode($incidentType->field_schema), true),
            'doc_number_suffix' => null,
            'doc_number_module' => null,
        ]);

        return back()->with('success', 'Type cloned successfully.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'integer', 'exists:incident_types,id'],
        ]);

        foreach ($validated['ids'] as $index => $id) {
            IncidentType::where('id', $id)->update(['sort_order' => $index]);
        }

        return back()->with('success', 'Order saved.');
    }

    public function fields(IncidentType $incidentType): Response
    {
        $incidentType->load('category');

        return Inertia::render('admin/incident-types/Fields', [
            'incidentType' => $incidentType,
        ]);
    }

    public function updateFieldSchema(UpdateFieldSchemaRequest $request, IncidentType $incidentType): RedirectResponse
    {
        $incidentType->update(['field_schema' => $request->validated()['field_schema']]);

        return back()->with('success', 'Field schema updated.');
    }
}
