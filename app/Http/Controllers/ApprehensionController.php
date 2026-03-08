<?php

namespace App\Http\Controllers;

use App\Exports\ApprehensionExport;
use App\Http\Requests\Apprehension\UpdateApprehensionRequest;
use App\Models\Apprehension;
use App\Models\Barangay;
use App\Models\Operator;
use App\Models\Violation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ApprehensionController extends Controller
{
    /**
     * Valid columns for sorting.
     *
     * @var list<string>
     */
    private const SORTABLE_COLUMNS = [
        'doc_number',
        'apprehension_date',
        'violation_type',
        'vehicle_type',
        'plate_number',
        'ovr_number',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'violation_type', 'barangay_id']);

        $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
            ? $request->input('sort')
            : 'apprehension_date';

        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = min((int) $request->input('per_page', 25), 100);

        $apprehensions = Apprehension::query()
            ->filtered($filters)
            ->with(['barangay', 'operator'])
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        $apprehensions->through(function (Apprehension $a) {
            $a->scene_photo_url = $a->getFirstMediaUrl('apprehension_photo');
            $a->ovr_photo_url = $a->getFirstMediaUrl('ovr_photo');

            return $a;
        });

        return Inertia::render('modules/apprehensions/Index', [
            'apprehensions' => $apprehensions,
            'filters' => $filters,
            'barangays' => Barangay::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'operators' => Operator::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'violationTypes' => Violation::VIOLATION_TYPES,
            'vehicleTypes' => Violation::VEHICLE_TYPES,
        ]);
    }

    public function update(UpdateApprehensionRequest $request, Apprehension $apprehension): RedirectResponse
    {
        Gate::authorize('update', $apprehension);

        $validated = $request->validated();

        $photoFields = ['apprehension_photo', 'ovr_photo'];
        $photos = array_intersect_key($validated, array_flip($photoFields));
        $data = array_diff_key($validated, array_flip($photoFields));

        $apprehension->update($data);

        foreach ($photos as $collection => $file) {
            if ($file instanceof UploadedFile) {
                $apprehension->addMedia($file)->toMediaCollection($collection);
            }
        }

        return back()->with('success', 'Apprehension updated successfully.');
    }

    public function destroy(Apprehension $apprehension): RedirectResponse
    {
        Gate::authorize('delete', $apprehension);

        $apprehension->delete();

        return back()->with('success', 'Apprehension deleted.');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'violation_type', 'barangay_id']);

        $filename = 'Apprehensions_'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(new ApprehensionExport($filters), $filename);
    }
}
