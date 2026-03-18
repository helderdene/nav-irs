<?php

namespace App\Http\Controllers;

use App\Exports\Reports\AnnualSummaryReportExport;
use App\Exports\Reports\DynamicIncidentReportExport;
use App\Exports\Reports\MonthlyAccommodationReportExport;
use App\Models\Barangay;
use App\Models\Incident;
use App\Models\IncidentType;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class ReportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('modules/reports/Index', [
            'barangays' => Barangay::query()
                ->where('is_active', true)
                ->select(['id', 'name'])
                ->orderBy('name')
                ->get(),
            'incidentTypes' => IncidentType::query()
                ->active()
                ->ordered()
                ->with('category:id,name,color')
                ->get(['id', 'name', 'slug', 'icon', 'incident_category_id']),
        ]);
    }

    public function export(Request $request, IncidentType $incidentType): BinaryFileResponse|HttpResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'barangay_id']);
        $format = $request->input('format', 'excel');

        $this->logReportGeneration($incidentType->name.' Report', $format, $filters, $request);

        $filename = str_replace(' ', '_', $incidentType->name).'_Report_'.now()->format('Y-m-d');

        if ($format === 'pdf') {
            $fields = collect($incidentType->field_schema ?? [])
                ->filter(fn (array $f) => $f['type'] !== 'photo')
                ->sortBy('sort_order')
                ->values()
                ->all();

            $records = Incident::query()
                ->where('incident_type_id', $incidentType->id)
                ->filtered($filters)
                ->with(['barangay', 'operator'])
                ->orderBy('date', 'desc')
                ->get();

            $logoPath = public_path('images/navotas-seal.png');
            $logoBase64 = file_exists($logoPath)
                ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
                : null;

            $dateFrom = $filters['date_from'] ?? null;
            $dateTo = $filters['date_to'] ?? null;
            $subtitle = ($dateFrom && $dateTo)
                ? date('M d, Y', strtotime($dateFrom)).' - '.date('M d, Y', strtotime($dateTo))
                : 'All Records';

            return Pdf::loadView('reports.dynamic-incident', [
                'incidentType' => $incidentType,
                'records' => $records,
                'fields' => $fields,
                'logoBase64' => $logoBase64,
                'subtitle' => $subtitle,
                'generatedBy' => auth()->user()->name,
                'generatedAt' => now()->format('F d, Y h:i A'),
            ])->setPaper('a4', 'landscape')->download("{$filename}.pdf");
        }

        return Excel::download(
            new DynamicIncidentReportExport($incidentType, $filters),
            "{$filename}.xlsx",
        );
    }

    public function monthlyAccommodation(Request $request, ReportService $reportService): BinaryFileResponse|HttpResponse
    {
        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);
        $format = $request->input('format', 'excel');

        $this->logReportGeneration('Monthly Accommodation Report', $format, compact('year', 'month'), $request);

        $monthName = date('F', mktime(0, 0, 0, $month, 1));
        $filename = "Monthly_Accommodation_Report_{$monthName}_{$year}";

        if ($format === 'pdf') {
            $logoPath = public_path('images/navotas-seal.png');
            $logoBase64 = file_exists($logoPath)
                ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
                : null;

            return Pdf::loadView('reports.monthly-accommodation', [
                'moduleCounts' => $reportService->getMonthlyModuleCounts($year, $month),
                'typeLabels' => $reportService->getActiveTypeLabels(),
                'logoBase64' => $logoBase64,
                'subtitle' => "Month of {$monthName} {$year}",
                'generatedBy' => auth()->user()->name,
                'generatedAt' => now()->format('F d, Y h:i A'),
            ])->setPaper('a4', 'portrait')->download("{$filename}.pdf");
        }

        return Excel::download(
            new MonthlyAccommodationReportExport($year, $month),
            "{$filename}.xlsx",
        );
    }

    public function annualSummary(Request $request, ReportService $reportService): BinaryFileResponse|HttpResponse
    {
        $year = (int) $request->input('year', now()->year);
        $format = $request->input('format', 'excel');

        $this->logReportGeneration('Annual Summary Report', $format, compact('year'), $request);

        $filename = "Annual_Summary_Report_{$year}";

        if ($format === 'pdf') {
            $logoPath = public_path('images/navotas-seal.png');
            $logoBase64 = file_exists($logoPath)
                ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
                : null;

            return Pdf::loadView('reports.annual-summary', [
                'year' => $year,
                'typeLabels' => $reportService->getActiveTypeLabels(),
                'annualData' => $reportService->getAnnualModuleCounts($year),
                'annualTotals' => $reportService->getAnnualTotals($year),
                'logoBase64' => $logoBase64,
                'generatedBy' => auth()->user()->name,
                'generatedAt' => now()->format('F d, Y h:i A'),
            ])->setPaper('a4', 'landscape')->download("{$filename}.pdf");
        }

        return Excel::download(
            new AnnualSummaryReportExport($year),
            "{$filename}.xlsx",
        );
    }

    /**
     * Log report generation in the audit trail.
     *
     * @param  array<string, mixed>  $filters
     */
    private function logReportGeneration(string $report, string $format, array $filters, Request $request): void
    {
        activity('report')
            ->causedBy($request->user())
            ->withProperties([
                'report' => $report,
                'format' => $format,
                'filters' => $filters,
                'ip' => $request->ip(),
            ])
            ->log("Generated {$report} ({$format})");
    }
}
