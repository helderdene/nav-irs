<?php

namespace App\Http\Controllers;

use App\Exports\ElectricalIncidentExport;
use App\Http\Requests\ElectricalIncident\UpdateElectricalIncidentRequest;
use App\Models\Barangay;
use App\Models\ElectricalIncident;
use App\Models\Operator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ElectricalIncidentController extends Controller
{
    /**
     * Valid columns for sorting.
     *
     * @var list<string>
     */
    private const SORTABLE_COLUMNS = [
        'doc_number',
        'incident_date',
        'barangay_id',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'barangay_id']);

        $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
            ? $request->input('sort')
            : 'incident_date';

        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = min((int) $request->input('per_page', 25), 100);

        $electricalIncidents = ElectricalIncident::query()
            ->filtered($filters)
            ->with(['barangay', 'operator'])
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        $electricalIncidents->through(function (ElectricalIncident $e) {
            $e->photo_url = $e->getFirstMediaUrl('photo');

            return $e;
        });

        return Inertia::render('modules/electrical-incidents/Index', [
            'electricalIncidents' => $electricalIncidents,
            'filters' => $filters,
            'barangays' => Barangay::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'operators' => Operator::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateElectricalIncidentRequest $request, ElectricalIncident $electricalIncident): RedirectResponse
    {
        Gate::authorize('update', $electricalIncident);

        $validated = $request->validated();

        $photoFields = ['photo'];
        $photos = array_intersect_key($validated, array_flip($photoFields));
        $data = array_diff_key($validated, array_flip($photoFields));

        $electricalIncident->update($data);

        foreach ($photos as $collection => $file) {
            if ($file instanceof UploadedFile) {
                $electricalIncident->addMedia($file)->toMediaCollection($collection);
            }
        }

        return back()->with('success', 'Electrical incident updated successfully.');
    }

    public function destroy(ElectricalIncident $electricalIncident): RedirectResponse
    {
        Gate::authorize('delete', $electricalIncident);

        $electricalIncident->delete();

        return back()->with('success', 'Electrical incident deleted.');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'barangay_id']);

        $filename = 'ElectricalIncidents_'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(new ElectricalIncidentExport($filters), $filename);
    }
}
