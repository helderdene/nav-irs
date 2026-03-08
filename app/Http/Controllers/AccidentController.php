<?php

namespace App\Http\Controllers;

use App\Enums\AccidentPartyType;
use App\Exports\AccidentExport;
use App\Http\Requests\Accident\UpdateAccidentRequest;
use App\Models\Accident;
use App\Models\Barangay;
use App\Models\Operator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AccidentController extends Controller
{
    /**
     * Valid columns for sorting.
     *
     * @var list<string>
     */
    private const SORTABLE_COLUMNS = [
        'doc_number',
        'accident_date',
        'party_type',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'barangay_id', 'party_type']);

        $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
            ? $request->input('sort')
            : 'accident_date';

        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = min((int) $request->input('per_page', 25), 100);

        $accidents = Accident::query()
            ->filtered($filters)
            ->with(['barangay', 'operator'])
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        $accidents->through(function (Accident $a) {
            $a->scene_photo_url = $a->getFirstMediaUrl('photo');
            $a->ovr_photo_url = $a->getFirstMediaUrl('ovr_photo');

            return $a;
        });

        return Inertia::render('modules/accidents/Index', [
            'accidents' => $accidents,
            'filters' => $filters,
            'barangays' => Barangay::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'operators' => Operator::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'partyTypes' => array_column(AccidentPartyType::cases(), 'value'),
        ]);
    }

    public function update(UpdateAccidentRequest $request, Accident $accident): RedirectResponse
    {
        Gate::authorize('update', $accident);

        $validated = $request->validated();

        $photoFields = ['photo', 'ovr_photo'];
        $photos = array_intersect_key($validated, array_flip($photoFields));
        $data = array_diff_key($validated, array_flip($photoFields));

        $accident->update($data);

        foreach ($photos as $collection => $file) {
            if ($file instanceof UploadedFile) {
                $accident->addMedia($file)->toMediaCollection($collection);
            }
        }

        return back()->with('success', 'Accident updated successfully.');
    }

    public function destroy(Accident $accident): RedirectResponse
    {
        Gate::authorize('delete', $accident);

        $accident->delete();

        return back()->with('success', 'Accident deleted.');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'barangay_id', 'party_type']);

        $filename = 'Accidents_'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(new AccidentExport($filters), $filename);
    }
}
