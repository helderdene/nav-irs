<?php

namespace App\Http\Controllers;

use App\Exports\WasteDisposalExport;
use App\Http\Requests\WasteDisposal\UpdateWasteDisposalRequest;
use App\Models\Barangay;
use App\Models\Operator;
use App\Models\WasteDisposal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WasteDisposalController extends Controller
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
        'cleanup_at',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'barangay_id', 'cleanup_status']);

        $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
            ? $request->input('sort')
            : 'incident_date';

        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = min((int) $request->input('per_page', 25), 100);

        $wasteDisposals = WasteDisposal::query()
            ->filtered($filters)
            ->with(['barangay', 'operator'])
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        $wasteDisposals->through(function (WasteDisposal $w) {
            $w->photo_before_url = $w->getFirstMediaUrl('photo_before');
            $w->photo_after_url = $w->getFirstMediaUrl('photo_after');

            return $w;
        });

        return Inertia::render('modules/waste-disposals/Index', [
            'wasteDisposals' => $wasteDisposals,
            'filters' => $filters,
            'barangays' => Barangay::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'operators' => Operator::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateWasteDisposalRequest $request, WasteDisposal $wasteDisposal): RedirectResponse
    {
        Gate::authorize('update', $wasteDisposal);

        $validated = $request->validated();

        $photoFields = ['photo_before', 'photo_after'];
        $photos = array_intersect_key($validated, array_flip($photoFields));
        $data = array_diff_key($validated, array_flip($photoFields));

        $wasteDisposal->update($data);

        foreach ($photos as $collection => $file) {
            if ($file instanceof UploadedFile) {
                $wasteDisposal->addMedia($file)->toMediaCollection($collection);
            }
        }

        return back()->with('success', 'Waste disposal updated successfully.');
    }

    public function destroy(WasteDisposal $wasteDisposal): RedirectResponse
    {
        Gate::authorize('delete', $wasteDisposal);

        $wasteDisposal->delete();

        return back()->with('success', 'Waste disposal deleted.');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'barangay_id', 'cleanup_status']);

        $filename = 'WasteDisposals_'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(new WasteDisposalExport($filters), $filename);
    }
}
