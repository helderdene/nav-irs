<?php

namespace App\Http\Controllers;

use App\Enums\CctvRequestResult;
use App\Enums\CctvRequestStatus;
use App\Exports\CctvRequestExport;
use App\Http\Requests\CctvRequest\StoreCctvRequestRequest;
use App\Http\Requests\CctvRequest\UpdateCctvRequestRequest;
use App\Models\Barangay;
use App\Models\CctvRequest;
use App\Models\Operator;
use App\Services\DocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CctvRequestController extends Controller
{
    /**
     * Valid columns for sorting.
     *
     * @var list<string>
     */
    private const SORTABLE_COLUMNS = [
        'doc_number',
        'request_date',
        'case_type',
        'requesting_party',
        'location',
        'result',
        'status',
        'csp_number',
    ];

    public function __construct(
        public DocumentNumberService $documentNumberService,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only([
            'date_from', 'date_to', 'result', 'case_type',
            'barangay_id', 'operator_id', 'status', 'search',
        ]);

        $sort = in_array($request->input('sort'), self::SORTABLE_COLUMNS)
            ? $request->input('sort')
            : 'request_date';

        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
        $perPage = min((int) $request->input('per_page', 25), 100);

        $requests = CctvRequest::query()
            ->filtered($filters)
            ->with(['barangay', 'operator'])
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('modules/cctv-requests/Index', [
            'requests' => $requests,
            'filters' => $filters,
            'barangays' => Barangay::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'operators' => Operator::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'caseTypes' => CctvRequest::CASE_TYPES,
            'userOperatorId' => $request->user()->operator_id,
        ]);
    }

    public function store(StoreCctvRequestRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $docNumber = $this->documentNumberService->generate(
            'cctv_request',
            Carbon::parse($validated['request_date']),
        );

        CctvRequest::query()->create([
            ...$validated,
            'doc_number' => $docNumber,
            'result' => $validated['result'] ?? CctvRequestResult::Pending->value,
            'status' => CctvRequestStatus::Open,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'CCTV request created successfully.');
    }

    public function update(UpdateCctvRequestRequest $request, CctvRequest $cctvRequest): RedirectResponse
    {
        Gate::authorize('update', $cctvRequest);

        $validated = $request->validated();

        if (! array_key_exists('result', $validated) || $validated['result'] === null) {
            unset($validated['result']);
        }

        $cctvRequest->update($validated);

        return back()->with('success', 'CCTV request updated successfully.');
    }

    public function submitForApproval(CctvRequest $cctvRequest): RedirectResponse
    {
        Gate::authorize('update', $cctvRequest);

        abort_unless($cctvRequest->status === CctvRequestStatus::Open, 422);

        $cctvRequest->update(['status' => CctvRequestStatus::ForApproval]);

        return back()->with('success', 'Request submitted for approval.');
    }

    public function approve(Request $request, CctvRequest $cctvRequest): RedirectResponse
    {
        Gate::authorize('approve', $cctvRequest);

        abort_unless($cctvRequest->status === CctvRequestStatus::ForApproval, 422);

        $request->validate([
            'csp_number' => ['required', 'string', 'max:50'],
        ]);

        $cctvRequest->update([
            'status' => CctvRequestStatus::Approved,
            'csp_number' => $request->input('csp_number'),
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Request approved.');
    }

    public function close(CctvRequest $cctvRequest): RedirectResponse
    {
        Gate::authorize('close', $cctvRequest);

        abort_unless(in_array($cctvRequest->status, [CctvRequestStatus::Open, CctvRequestStatus::ForApproval]), 422);

        $cctvRequest->update(['status' => CctvRequestStatus::Closed]);

        return back()->with('success', 'Request closed.');
    }

    public function destroy(CctvRequest $cctvRequest): RedirectResponse
    {
        Gate::authorize('delete', $cctvRequest);

        $cctvRequest->delete();

        return back()->with('success', 'CCTV request deleted.');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filters = $request->only([
            'date_from', 'date_to', 'result', 'case_type',
            'barangay_id', 'operator_id', 'status', 'search',
        ]);

        $filename = 'CCTV_Requests_'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(new CctvRequestExport($filters), $filename);
    }
}
