<?php

namespace App\Http\Controllers;

use App\Exports\Reports\AnnualSummaryReportExport;
use App\Exports\Reports\ApprehensionsReportExport;
use App\Exports\Reports\CctvRequestsReportExport;
use App\Exports\Reports\ElectricalIncidentsReportExport;
use App\Exports\Reports\MonthlyAccommodationReportExport;
use App\Exports\Reports\ViolationsReportExport;
use App\Exports\Reports\WasteDisposalReportExport;
use App\Models\Apprehension;
use App\Models\Barangay;
use App\Models\CctvRequest;
use App\Models\ElectricalIncident;
use App\Models\Violation;
use App\Models\WasteDisposal;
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
            'caseTypes' => CctvRequest::CASE_TYPES,
            'violationTypes' => Violation::VIOLATION_TYPES,
        ]);
    }

    public function cctvRequests(Request $request): BinaryFileResponse|HttpResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'barangay_id', 'case_type']);
        $format = $request->input('format', 'excel');

        $this->logReportGeneration('CCTV Requests Summary', $format, $filters, $request);

        $filename = 'CCTV_Requests_Report_'.now()->format('Y-m-d');

        if ($format === 'pdf') {
            return $this->generatePdf(
                'reports.cctv-requests',
                $filters,
                CctvRequest::class,
                'request_date',
                "{$filename}.pdf",
            );
        }

        return Excel::download(
            new CctvRequestsReportExport($filters),
            "{$filename}.xlsx",
        );
    }

    public function violations(Request $request): BinaryFileResponse|HttpResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'barangay_id', 'violation_type']);
        $format = $request->input('format', 'excel');

        $this->logReportGeneration('Violations Report', $format, $filters, $request);

        $filename = 'Violations_Report_'.now()->format('Y-m-d');

        if ($format === 'pdf') {
            return $this->generatePdf(
                'reports.violations',
                $filters,
                Violation::class,
                'violation_date',
                "{$filename}.pdf",
            );
        }

        return Excel::download(
            new ViolationsReportExport($filters),
            "{$filename}.xlsx",
        );
    }

    public function apprehensions(Request $request): BinaryFileResponse|HttpResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'barangay_id', 'violation_type']);
        $format = $request->input('format', 'excel');

        $this->logReportGeneration('Apprehensions Report', $format, $filters, $request);

        $filename = 'Apprehensions_Report_'.now()->format('Y-m-d');

        if ($format === 'pdf') {
            return $this->generatePdf(
                'reports.apprehensions',
                $filters,
                Apprehension::class,
                'apprehension_date',
                "{$filename}.pdf",
            );
        }

        return Excel::download(
            new ApprehensionsReportExport($filters),
            "{$filename}.xlsx",
        );
    }

    public function wasteDisposal(Request $request): BinaryFileResponse|HttpResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'barangay_id', 'cleanup_status']);
        $format = $request->input('format', 'excel');

        $this->logReportGeneration('Waste Disposal Log', $format, $filters, $request);

        $filename = 'Waste_Disposal_Report_'.now()->format('Y-m-d');

        if ($format === 'pdf') {
            return $this->generatePdf(
                'reports.waste-disposal',
                $filters,
                WasteDisposal::class,
                'incident_date',
                "{$filename}.pdf",
            );
        }

        return Excel::download(
            new WasteDisposalReportExport($filters),
            "{$filename}.xlsx",
        );
    }

    public function electricalIncidents(Request $request): BinaryFileResponse|HttpResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'barangay_id']);
        $format = $request->input('format', 'excel');

        $this->logReportGeneration('Electrical Incidents Report', $format, $filters, $request);

        $filename = 'Electrical_Incidents_Report_'.now()->format('Y-m-d');

        if ($format === 'pdf') {
            return $this->generatePdfPortrait(
                'reports.electrical-incidents',
                $filters,
                ElectricalIncident::class,
                'incident_date',
                "{$filename}.pdf",
            );
        }

        return Excel::download(
            new ElectricalIncidentsReportExport($filters),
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
                'moduleLabels' => $reportService->getModuleLabels(),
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

    /**
     * Generate a PDF report from a Blade view.
     *
     * @param  array<string, mixed>  $filters
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     */
    private function generatePdf(string $view, array $filters, string $modelClass, string $dateColumn, string $filename, string $orientation = 'landscape'): HttpResponse
    {
        $records = $modelClass::query()
            ->filtered($filters)
            ->with(['barangay', 'operator'])
            ->orderBy($dateColumn, 'desc')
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

        return Pdf::loadView($view, [
            'records' => $records,
            'logoBase64' => $logoBase64,
            'subtitle' => $subtitle,
            'generatedBy' => auth()->user()->name,
            'generatedAt' => now()->format('F d, Y h:i A'),
        ])->setPaper('a4', $orientation)->download($filename);
    }

    /**
     * Generate a portrait-orientation PDF report from a Blade view.
     *
     * @param  array<string, mixed>  $filters
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $modelClass
     */
    private function generatePdfPortrait(string $view, array $filters, string $modelClass, string $dateColumn, string $filename): HttpResponse
    {
        return $this->generatePdf($view, $filters, $modelClass, $dateColumn, $filename, 'portrait');
    }
}
