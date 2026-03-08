<?php

namespace App\Http\Controllers;

use App\Exports\ViolationNoOvrExport;
use App\Exports\ViolationWithOvrExport;
use App\Http\Requests\Violation\UpdateViolationRequest;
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

class ViolationController extends Controller
{
    /**
     * Valid columns for sorting.
     *
     * @var list<string>
     */
    private const SORTABLE_COLUMNS = [
        'doc_number',
        'violation_date',
        'violation_type',
        'vehicle_type',
        'plate_number',
        'enforcer_name',
        'ovr_number',
        'outcome',
    ];

    public function index(Request $request): Response
    {
        $tab = $request->input('tab', 'with-ovr');
        $hasOvr = $tab === 'with-ovr';

        $filters = $request->only(['date_from', 'date_to', 'violation_type', 'barangay_id']);

        $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
            ? $request->input('sort')
            : 'violation_date';

        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = min((int) $request->input('per_page', 25), 100);

        $violations = Violation::query()
            ->where('has_ovr', $hasOvr)
            ->filtered($filters)
            ->with(['barangay', 'operator'])
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        $violations->through(function (Violation $v) {
            $v->photo_before_url = $v->getFirstMediaUrl('photo_before');
            $v->photo_after_url = $v->getFirstMediaUrl('photo_after');
            $v->ovr_photo_url = $v->getFirstMediaUrl('ovr_photo');

            return $v;
        });

        return Inertia::render('modules/violations/Index', [
            'violations' => $violations,
            'filters' => $filters,
            'tab' => $tab,
            'barangays' => Barangay::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'operators' => Operator::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'violationTypes' => Violation::VIOLATION_TYPES,
            'vehicleTypes' => Violation::VEHICLE_TYPES,
        ]);
    }

    public function update(UpdateViolationRequest $request, Violation $violation): RedirectResponse
    {
        Gate::authorize('update', $violation);

        $validated = $request->validated();

        $photoFields = ['photo_before', 'photo_after', 'ovr_photo'];
        $photos = array_intersect_key($validated, array_flip($photoFields));
        $data = array_diff_key($validated, array_flip($photoFields));

        $violation->update($data);

        foreach ($photos as $collection => $file) {
            if ($file instanceof UploadedFile) {
                $violation->addMedia($file)->toMediaCollection($collection);
            }
        }

        return back()->with('success', 'Violation updated successfully.');
    }

    public function destroy(Violation $violation): RedirectResponse
    {
        Gate::authorize('delete', $violation);

        $violation->delete();

        return back()->with('success', 'Violation deleted.');
    }

    public function exportWithOvr(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'violation_type', 'barangay_id']);

        $filename = 'Violations_WithOVR_'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(new ViolationWithOvrExport($filters), $filename);
    }

    public function exportNoOvr(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'violation_type', 'barangay_id']);

        $filename = 'Violations_NoOVR_'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(new ViolationNoOvrExport($filters), $filename);
    }
}
