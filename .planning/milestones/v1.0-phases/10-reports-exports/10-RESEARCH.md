# Phase 10: Reports & Exports - Research

**Researched:** 2026-03-08
**Domain:** Report generation (styled Excel + PDF) with Maatwebsite/Excel 3.1 and barryvdh/laravel-dompdf 3.x
**Confidence:** HIGH

## Summary

Phase 10 creates a dedicated Reports page with 7 report cards, each offering styled Excel and PDF downloads with per-card filter controls. The project already has Maatwebsite/Excel 3.1.67 installed with 7 basic export classes (`FromQuery` + `WithHeadings` + `WithMapping`). The new styled exports will be separate classes that add `WithStyles`, `WithDrawings`, `WithEvents`, `WithColumnWidths`, and `ShouldAutoSize` concerns on top of the existing query patterns. PDF generation requires installing barryvdh/laravel-dompdf v3.1.1 (supports Laravel 12) and creating Blade templates for each report.

The city logo (`navotas-seal.png`, 16KB) already exists at `public/images/navotas-seal.png` and is referenced by AppLogo.vue. This same file will be embedded in both Excel headers (via `WithDrawings` / `PhpOffice\PhpSpreadsheet\Worksheet\Drawing`) and PDF Blade templates (via base64 encoding with `public_path()`). All 6 module models already have `scopeFiltered()` methods that accept the same `$filters` array shape, making query logic highly reusable.

**Primary recommendation:** Create a `ReportController` with a single `index` method for the Inertia page and 7 `generate{Report}` methods that accept `format` (excel/pdf) and `filters` parameters. Create new styled export classes in `app/Exports/Reports/` subdirectory to keep them separate from the existing basic exports. Create Blade views in `resources/views/reports/` for PDF templates. Use a shared `HasReportStyling` trait for the common Excel styling logic (logo, header colors, alternating rows, frozen pane, totals row).

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions
- Card grid layout: 3 cards per row on desktop, responsive down to 1 column on mobile
- 7 report cards total (added Electrical Incidents beyond the original 6 in the spec):
  1. CCTV Requests Summary (Excel + PDF)
  2. Violations Report (Excel + PDF)
  3. Apprehensions Report (Excel + PDF)
  4. Waste Disposal Log (Excel + PDF)
  5. Electrical Incidents Report (Excel + PDF)
  6. Monthly Accommodation Report (Excel + PDF)
  7. Annual Summary Report (Excel + PDF)
- Each card shows: report name, description, format icon (Excel/PDF), and a Generate dropdown button
- Filters embedded inside each card (date range picker, optional barangay/type filters per report)
- Monthly Accommodation card uses month/year selector; Annual Summary uses year selector
- Replaces the current ComingSoon placeholder at `/reports` route
- Enhanced styled format for Reports page exports (NOT the existing per-module inline exports)
- Title row with Navotas city logo image on the left, report title centered, date range on the right
- Styled column headers: bold text, colored background
- Alternating row shading for readability
- Auto-width columns
- Frozen header row
- Totals/summary row at bottom with record count and countable breakdowns
- Existing per-module inline exports stay as basic quick data dumps (two tiers: quick vs formal)
- Use DomPDF (barryvdh/laravel-dompdf) instead of PhpWord for document generation
- All 7 reports offer both Excel and PDF format options
- Generate button has dropdown: default click = Excel, dropdown reveals PDF option
- PDF templates rendered from Blade views with CSS styling
- Professional government-style layout: city logo header, report title, formatted tables, footer
- Monthly Accommodation Report: reasonable default template (city logo, title, month/year, summary table per module, record counts, generated-by footer)
- Annual Summary Report: full-year summary across all modules in PDF format
- Synchronous generation and immediate download (no queuing)
- Admin and Operator roles can access Reports page and generate any report
- Enforcers cannot access the Reports page
- All report generations logged in audit trail (who, which report, filters used, timestamp)
- No rate limiting on report generation
- Sidebar 'Reports' link: plain link with no badge count

### Claude's Discretion
- Exact card styling and spacing within the grid
- DomPDF Blade template structure and CSS details
- How to organize the ReportController (single controller with type param vs separate methods)
- City logo file placement and management (storage path)
- Exact filter combinations per report card (which cards get barangay filter vs just date range)

### Deferred Ideas (OUT OF SCOPE)
None -- discussion stayed within phase scope
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|-----------------|
| REPT-01 | User can generate CCTV Requests Summary report (Excel/PDF) for date range | CctvRequestExport query pattern exists; new styled class adds WithStyles + WithDrawings + AfterSheet. PDF via DomPDF Blade template. |
| REPT-02 | User can generate Monthly Accommodation Report (PDF, formatted with city logo) | Cross-module aggregation query (similar to DashboardService pattern). Blade PDF template with base64 logo embed. Month/year filter. |
| REPT-03 | User can generate Violations Report (Excel/PDF) for date range | ViolationWithOvrExport + ViolationNoOvrExport patterns exist; combine into single styled report with has_ovr breakdown in totals. |
| REPT-04 | User can generate Apprehensions Report (Excel/PDF) for date range | ApprehensionExport query pattern exists; add styling concerns. |
| REPT-05 | User can generate Waste Disposal Log (Excel/PDF) for date range | WasteDisposalExport query pattern exists; add styling concerns. Cleanup status breakdown in totals. |
| REPT-06 | User can generate Annual Summary Report (PDF) for full year | Cross-module aggregation query similar to DashboardService.getModuleCounts(). Year filter. Full-year summary Blade template. |
| REPT-07 | All exports respect active filter set (date range, barangay, case type) | All models have scopeFiltered() accepting consistent $filters array shape. Pass filters from card UI to controller to export class. |
| REPT-08 | Reports page with export controls and filter options | Replace ComingSoon placeholder at /reports. ReportController + Inertia Vue page with 7 cards in 3-column grid. |
</phase_requirements>

## Standard Stack

### Core
| Library | Version | Purpose | Why Standard |
|---------|---------|---------|--------------|
| maatwebsite/excel | 3.1.67 | Styled Excel exports | Already installed; WithStyles, WithDrawings, WithEvents, WithColumnWidths, ShouldAutoSize concerns |
| barryvdh/laravel-dompdf | 3.1.1 | PDF generation from Blade views | De facto Laravel PDF package; supports Laravel 12; Pdf::loadView() -> download() |
| PhpOffice/PhpSpreadsheet | (bundled with maatwebsite) | Underlying Excel engine | Drawing class for logo, freezePane, cell styling API |

### Supporting
| Library | Version | Purpose | When to Use |
|---------|---------|---------|-------------|
| spatie/laravel-activitylog | (already installed) | Audit logging of report generation | Log who generated which report with filters and timestamp |
| spatie/laravel-permission | (already installed) | Role-based access control | Restrict Reports page to admin + operator roles |

### Alternatives Considered
| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| DomPDF | PhpWord (original spec) | User chose DomPDF -- simpler Blade-based templates, native PDF output without Word-to-PDF conversion |
| DomPDF | Browsershot/Puppeteer | Heavier dependency; requires Chrome binary on server; overkill for table-based reports |

**Installation:**
```bash
composer require barryvdh/laravel-dompdf
php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider"
```

## Architecture Patterns

### Recommended Project Structure
```
app/
├── Exports/                          # Existing basic exports (untouched)
│   ├── CctvRequestExport.php
│   ├── ViolationWithOvrExport.php
│   └── ...
├── Exports/Reports/                  # NEW: Styled report exports
│   ├── Concerns/
│   │   └── HasReportStyling.php      # Shared trait: logo, header, alternating rows, freeze, totals
│   ├── CctvRequestsReportExport.php
│   ├── ViolationsReportExport.php
│   ├── ApprehensionsReportExport.php
│   ├── WasteDisposalReportExport.php
│   ├── ElectricalIncidentsReportExport.php
│   ├── MonthlyAccommodationReportExport.php
│   └── AnnualSummaryReportExport.php
├── Http/Controllers/
│   └── ReportController.php          # Index page + generate endpoints
├── Services/
│   └── ReportService.php             # Cross-module aggregation for Monthly/Annual
resources/
├── views/reports/                    # NEW: PDF Blade templates
│   ├── _header.blade.php             # Shared logo + title header partial
│   ├── _footer.blade.php             # Shared footer partial
│   ├── cctv-requests.blade.php
│   ├── violations.blade.php
│   ├── apprehensions.blade.php
│   ├── waste-disposal.blade.php
│   ├── electrical-incidents.blade.php
│   ├── monthly-accommodation.blade.php
│   └── annual-summary.blade.php
├── js/pages/modules/reports/
│   └── Index.vue                     # Reports page with card grid
```

### Pattern 1: Styled Export Class with Shared Trait
**What:** Each report export class implements multiple Maatwebsite concerns and uses a shared trait for common styling.
**When to use:** All 7 Excel report exports.
**Example:**
```php
// Source: Maatwebsite/Excel docs + project patterns
namespace App\Exports\Reports;

use App\Exports\Reports\Concerns\HasReportStyling;
use App\Models\CctvRequest;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CctvRequestsReportExport implements
    FromQuery,
    WithHeadings,
    WithMapping,
    WithStyles,
    WithDrawings,
    WithEvents,
    WithColumnWidths,
    WithCustomStartCell,
    ShouldAutoSize
{
    use HasReportStyling;

    public function __construct(
        public array $filters = [],
    ) {}

    public function startCell(): string
    {
        return 'A4'; // Leave rows 1-3 for logo/title header
    }

    public function query(): Builder
    {
        return CctvRequest::query()
            ->filtered($this->filters)
            ->with(['barangay', 'operator'])
            ->orderBy('request_date', 'desc');
    }

    // headings(), map() etc.
}
```

### Pattern 2: HasReportStyling Trait
**What:** Shared trait providing logo drawing, header styling, alternating rows, freeze pane, and totals row.
**When to use:** All styled Excel exports.
**Example:**
```php
// Source: Maatwebsite/Excel docs (WithDrawings, WithStyles, AfterSheet)
namespace App\Exports\Reports\Concerns;

use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

trait HasReportStyling
{
    abstract protected function reportTitle(): string;
    abstract protected function dateRangeLabel(): string;
    abstract protected function headerRowIndex(): int;  // row where headings start
    abstract protected function summaryData(): array;    // totals row data

    public function drawings(): Drawing
    {
        $drawing = new Drawing();
        $drawing->setName('City Logo');
        $drawing->setPath(public_path('images/navotas-seal.png'));
        $drawing->setHeight(60);
        $drawing->setCoordinates('A1');
        return $drawing;
    }

    public function styles(Worksheet $sheet): array
    {
        $headerRow = $this->headerRowIndex();
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]], // Title row
            $headerRow => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF1E3A5F'], // Navy header
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Merge title cells and set report title
                // ...

                // Freeze header row
                $headerRow = $this->headerRowIndex() + 1;
                $sheet->freezePane("A{$headerRow}");

                // Alternating row shading
                $highestRow = $sheet->getHighestRow();
                $highestCol = $sheet->getHighestColumn();
                for ($row = $this->headerRowIndex() + 1; $row <= $highestRow; $row++) {
                    if ($row % 2 === 0) {
                        $sheet->getStyle("A{$row}:{$highestCol}{$row}")->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()->setARGB('FFF2F6FA');
                    }
                }

                // Totals row at bottom
                // ...
            },
        ];
    }
}
```

### Pattern 3: PDF Generation via Blade + DomPDF
**What:** Render Blade template to PDF with embedded base64 logo.
**When to use:** All 7 PDF report downloads.
**Example:**
```php
// Source: barryvdh/laravel-dompdf docs
use Barryvdh\DomPDF\Facade\Pdf;

public function generateCctvRequestsPdf(Request $request): \Illuminate\Http\Response
{
    $filters = $request->only(['date_from', 'date_to', 'barangay_id']);
    $records = CctvRequest::query()
        ->filtered($filters)
        ->with(['barangay', 'operator'])
        ->orderBy('request_date', 'desc')
        ->get();

    $pdf = Pdf::loadView('reports.cctv-requests', [
        'records' => $records,
        'filters' => $filters,
        'logoBase64' => base64_encode(file_get_contents(public_path('images/navotas-seal.png'))),
        'generatedBy' => auth()->user()->name,
        'generatedAt' => now()->format('F j, Y g:i A'),
    ]);

    $pdf->setPaper('a4', 'landscape');

    // Log report generation
    activity('report')
        ->causedBy(auth()->user())
        ->withProperties([
            'report' => 'cctv-requests',
            'format' => 'pdf',
            'filters' => $filters,
            'ip' => $request->ip(),
        ])
        ->log('Generated CCTV Requests Summary (PDF)');

    return $pdf->download('CCTV_Requests_Summary_' . now()->format('Y-m-d') . '.pdf');
}
```

### Pattern 4: PDF Blade Template Structure
**What:** Shared partial layout for government-style PDF reports.
**When to use:** All PDF templates.
**Example:**
```blade
{{-- resources/views/reports/cctv-requests.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 11px; }
        .header { text-align: center; margin-bottom: 20px; }
        .logo { width: 60px; height: 60px; }
        .title { font-size: 16px; font-weight: bold; margin: 5px 0; }
        .subtitle { font-size: 12px; color: #666; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #1E3A5F; color: white; padding: 6px 8px; text-align: left; font-size: 10px; }
        td { padding: 5px 8px; border-bottom: 1px solid #e0e0e0; font-size: 10px; }
        tr:nth-child(even) td { background: #f2f6fa; }
        .footer { margin-top: 20px; font-size: 9px; color: #999; text-align: center; }
        .totals { font-weight: bold; background: #e8edf2; }
    </style>
</head>
<body>
    <div class="header">
        <img src="data:image/png;base64,{{ $logoBase64 }}" class="logo">
        <div class="title">City of Navotas - CCTV Division</div>
        <div class="subtitle">CCTV Requests Summary Report</div>
        <div class="subtitle">
            {{ $filters['date_from'] ?? 'All' }} - {{ $filters['date_to'] ?? 'Present' }}
        </div>
    </div>
    <table>
        <thead><tr>
            <th>Doc #</th><th>Date</th><th>Case Type</th>
            {{-- ... --}}
        </tr></thead>
        <tbody>
            @foreach ($records as $record)
            <tr>
                <td>{{ $record->doc_number }}</td>
                {{-- ... --}}
            </tr>
            @endforeach
        </tbody>
        <tfoot><tr class="totals">
            <td colspan="...">Total: {{ $records->count() }} records</td>
        </tr></tfoot>
    </table>
    <div class="footer">
        Generated by {{ $generatedBy }} on {{ $generatedAt }}
    </div>
</body>
</html>
```

### Pattern 5: ReportController Organization
**What:** Single controller with one index method and individual generate methods per report.
**When to use:** This phase.
**Rationale:** 7 reports with different query logic and columns makes individual methods clearer than a dynamic dispatch approach. Each method is 20-30 lines.
**Example:**
```php
class ReportController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewReports');
        return Inertia::render('modules/reports/Index', [
            'barangays' => Barangay::query()->where('is_active', true)->select(['id', 'name'])->orderBy('name')->get(),
            'caseTypes' => CctvRequest::CASE_TYPES,
        ]);
    }

    public function cctvRequests(Request $request): BinaryFileResponse|\Illuminate\Http\Response
    {
        Gate::authorize('viewReports');
        $filters = $request->only(['date_from', 'date_to', 'barangay_id', 'case_type']);
        $format = $request->input('format', 'excel');

        // Audit log
        $this->logReportGeneration('cctv-requests', $format, $filters, $request);

        if ($format === 'pdf') {
            return $this->generatePdf('reports.cctv-requests', $filters, CctvRequest::class, 'request_date');
        }

        return Excel::download(
            new CctvRequestsReportExport($filters),
            'CCTV_Requests_Summary_' . now()->format('Y-m-d') . '.xlsx'
        );
    }
    // ... 6 more methods
}
```

### Pattern 6: Frontend Report Card Grid
**What:** Vue page with 7 report cards in a 3-column responsive grid.
**When to use:** Reports/Index.vue page.
**Example:**
```vue
<template>
    <AppLayout>
        <Head title="Reports & Export" />
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            <ReportCard
                v-for="report in reports"
                :key="report.key"
                :report="report"
                :barangays="barangays"
                @generate="handleGenerate"
            />
        </div>
    </AppLayout>
</template>
```

### Anti-Patterns to Avoid
- **Modifying existing basic exports:** Keep the 7 existing `app/Exports/*.php` files untouched. Create new styled versions in `app/Exports/Reports/`.
- **Using isRemoteEnabled for DomPDF images:** Embed images as base64, do not enable remote access. Base64 is more secure and reliable.
- **Dynamic report type routing:** Avoid a single `generate(string $type)` method that switches on type. Individual methods are more testable and explicit.
- **Using `DB::` for report queries:** Follow project convention. Use `Model::query()->filtered()` with Eloquent, not raw DB queries.
- **Queueing report generation:** Decision is synchronous generation. Government office data volumes are small (hundreds to low thousands of rows). No queue needed.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Excel cell styling | Manual PHPExcel manipulation | WithStyles concern + HasReportStyling trait | Maatwebsite provides clean concern-based API |
| Logo embedding in Excel | Raw GD/image manipulation | WithDrawings + PhpSpreadsheet Drawing class | Built-in support for file path images |
| PDF from HTML | Custom PDF rendering | barryvdh/laravel-dompdf Pdf::loadView() | De facto standard, handles CSS, page breaks, fonts |
| Alternating row colors | Manual CSS/style iteration | AfterSheet event with loop over getHighestRow() | PhpSpreadsheet provides row count automatically |
| Freeze pane | n/a | `$sheet->freezePane('A5')` | Single method call on PhpSpreadsheet sheet |
| Audit logging | Custom logging table | spatie/laravel-activitylog `activity()->log()` | Already used throughout all models in the project |

**Key insight:** Every styled Excel feature (logo, colors, frozen headers, alternating rows, totals) maps to a specific Maatwebsite concern or PhpSpreadsheet API call. The main engineering work is composing these into a reusable trait, not building custom rendering logic.

## Common Pitfalls

### Pitfall 1: WithCustomStartCell + WithDrawings Row Offset
**What goes wrong:** When using `WithCustomStartCell` to start data at row 4 (to leave space for logo/title), headings and data shift but styles referencing row numbers must account for the offset.
**Why it happens:** `startCell('A4')` means headings are at row 4, data starts at row 5. Style arrays in `styles()` must target row 4 for header styling, not row 1.
**How to avoid:** Use the `headerRowIndex()` abstract method in the trait to centralize the row number. All style references use this value.
**Warning signs:** Headers not styled, or logo overlapping data.

### Pitfall 2: DomPDF Image Loading Failures
**What goes wrong:** Images do not render in PDF output; show as broken image icons or empty space.
**Why it happens:** DomPDF by default has `isRemoteEnabled = false` and cannot load images via HTTP URLs or relative paths.
**How to avoid:** Always use base64 encoding: `base64_encode(file_get_contents(public_path('images/navotas-seal.png')))`. Pass the encoded string to the Blade view. Never use `<img src="/images/...">` in PDF templates.
**Warning signs:** PDF renders without logo, or DomPDF throws "unable to open" warning.

### Pitfall 3: Excel Export Memory with Large Datasets
**What goes wrong:** Memory exhaustion when exporting thousands of records with styling.
**Why it happens:** `FromQuery` streams chunks but `AfterSheet` styling (alternating rows) iterates all rows.
**How to avoid:** For this project: government office data volumes are small (hundreds to low thousands). Not a concern. If needed later, use `FromQuery` (already in pattern) which processes in chunks.
**Warning signs:** Timeout or memory limit errors on export.

### Pitfall 4: Violations Report With/Without OVR Merge
**What goes wrong:** Violations report shows either with-OVR or without-OVR records but not both.
**Why it happens:** Existing exports split into ViolationWithOvrExport and ViolationNoOvrExport. New styled report should combine both.
**How to avoid:** The new ViolationsReportExport should query ALL violations (no has_ovr filter) and include an "OVR Status" column. Totals row shows with-OVR count vs without-OVR count.
**Warning signs:** Missing records in the combined report.

### Pitfall 5: Route Naming Collision
**What goes wrong:** New report routes conflict with existing `reports.index` placeholder route.
**Why it happens:** The existing `Route::inertia('reports', ...)` with name `reports.index` must be replaced.
**How to avoid:** Replace the Route::inertia line with `Route::get('reports', [ReportController::class, 'index'])->name('reports.index')`. Keep the same name.
**Warning signs:** Route not found errors or stale cache.

### Pitfall 6: PDF CSS Compatibility
**What goes wrong:** CSS properties like `flexbox`, `grid`, or `float` do not render correctly in DomPDF.
**Why it happens:** DomPDF uses an older CSS rendering engine. It supports CSS 2.1 with partial CSS3 support. No flexbox or grid support.
**How to avoid:** Use only `table` layout, `position`, `margin`, `padding`, `border`, basic `font` properties, and `page-break` in PDF Blade templates. Test each template visually.
**Warning signs:** Layout broken in downloaded PDF vs expected design.

### Pitfall 7: Authorization Gate Registration
**What goes wrong:** 403 error when accessing /reports.
**Why it happens:** Need to define a `viewReports` gate (or use role middleware instead).
**How to avoid:** Use the `role:admin,operator` middleware on report routes rather than a custom gate. This follows the same pattern as the existing admin route group (`role:admin`).
**Warning signs:** Operators getting 403 on reports page.

## Code Examples

### Verified: Existing Export Pattern (reference)
```php
// Source: app/Exports/CctvRequestExport.php (existing)
class CctvRequestExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(public array $filters = []) {}

    public function query(): Builder
    {
        return CctvRequest::query()
            ->filtered($this->filters)
            ->with(['barangay', 'operator'])
            ->orderBy('request_date', 'desc');
    }
}
```

### Verified: DomPDF Download Pattern
```php
// Source: barryvdh/laravel-dompdf README
use Barryvdh\DomPDF\Facade\Pdf;

$pdf = Pdf::loadView('reports.cctv-requests', $data);
$pdf->setPaper('a4', 'landscape');
return $pdf->download('filename.pdf');
```

### Verified: WithDrawings Logo Embed
```php
// Source: docs.laravel-excel.com/3.1/exports/drawings.html
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

public function drawings(): Drawing
{
    $drawing = new Drawing();
    $drawing->setName('Logo');
    $drawing->setPath(public_path('images/navotas-seal.png'));
    $drawing->setHeight(60);
    $drawing->setCoordinates('A1');
    return $drawing;
}
```

### Verified: Freeze Pane via AfterSheet
```php
// Source: PhpSpreadsheet docs + Maatwebsite AfterSheet pattern
AfterSheet::class => function (AfterSheet $event) {
    $sheet = $event->sheet->getDelegate();
    $sheet->freezePane('A5'); // Freeze rows above row 5 (header at row 4)
}
```

### Verified: Alternating Row Colors via AfterSheet
```php
// Source: PhpSpreadsheet styling API
use PhpOffice\PhpSpreadsheet\Style\Fill;

$highestRow = $sheet->getHighestRow();
$highestCol = $sheet->getHighestColumn();
for ($row = 5; $row <= $highestRow; $row++) {
    if ($row % 2 === 0) {
        $sheet->getStyle("A{$row}:{$highestCol}{$row}")
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FFF2F6FA');
    }
}
```

### Verified: Audit Logging Pattern
```php
// Source: project pattern (spatie/laravel-activitylog used on all models)
activity('report')
    ->causedBy(auth()->user())
    ->withProperties([
        'report' => 'cctv-requests',
        'format' => 'pdf',
        'filters' => $filters,
        'ip' => request()->ip(),
    ])
    ->log('Generated CCTV Requests Summary (PDF)');
```

### Verified: Base64 Image in DomPDF Blade
```blade
{{-- Source: barryvdh/laravel-dompdf community pattern --}}
<img src="data:image/png;base64,{{ $logoBase64 }}" style="width: 60px; height: 60px;">
```

### Route Registration Pattern
```php
// Replace existing Route::inertia('reports', ...) with:
Route::middleware(['role:admin,operator'])->group(function () {
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/cctv-requests', [ReportController::class, 'cctvRequests'])->name('reports.cctv-requests');
    Route::get('reports/violations', [ReportController::class, 'violations'])->name('reports.violations');
    Route::get('reports/apprehensions', [ReportController::class, 'apprehensions'])->name('reports.apprehensions');
    Route::get('reports/waste-disposal', [ReportController::class, 'wasteDisposal'])->name('reports.waste-disposal');
    Route::get('reports/electrical-incidents', [ReportController::class, 'electricalIncidents'])->name('reports.electrical-incidents');
    Route::get('reports/monthly-accommodation', [ReportController::class, 'monthlyAccommodation'])->name('reports.monthly-accommodation');
    Route::get('reports/annual-summary', [ReportController::class, 'annualSummary'])->name('reports.annual-summary');
});
```

## State of the Art

| Old Approach | Current Approach | When Changed | Impact |
|--------------|------------------|--------------|--------|
| PhpWord for Word docs (original spec) | DomPDF for PDF generation | User decision in CONTEXT.md | Simpler Blade templates, native PDF output, no Word format needed |
| Basic FromQuery exports | Styled exports with WithStyles + WithDrawings | This phase | Two-tier system: quick inline (basic) + formal reports (styled) |
| No PDF support (out-of-scope in REQUIREMENTS.md) | DomPDF installed | User decision overrides out-of-scope | REQUIREMENTS.md out-of-scope note about PDF should be updated |

**Deprecated/outdated:**
- The original REQUIREMENTS.md marks "PDF report generation" as out of scope. User has explicitly overridden this by choosing DomPDF over PhpWord. The original Word-based approach is now obsolete for this project.

## Open Questions

1. **Monthly Accommodation Report format details**
   - What we know: City logo, title, month/year, summary table per module, record counts, generated-by footer. User said "build a reasonable default template now, can be refined later."
   - What's unclear: Exact table structure, which modules to include in the monthly summary, whether to include per-barangay breakdown.
   - Recommendation: Include all 6 modules with per-module row showing count. Add barangay breakdown sub-table. This matches the DashboardService aggregation pattern. Template can be refined when Division Head provides actual format.

2. **Annual Summary Report scope**
   - What we know: "Full-year summary across all modules in PDF format."
   - What's unclear: Level of detail -- just counts per module per month, or include top case types, barangay breakdowns, etc.
   - Recommendation: Include monthly counts per module (12-month table), yearly totals, top 10 case types, per-barangay totals. Mirror the dashboard data but for a full year.

3. **Filter combinations per report card**
   - What we know: Each card has embedded filters; date range is universal.
   - What's unclear: Exact filter set per card (marked as Claude's discretion).
   - Recommendation:
     - CCTV Requests: date range + barangay + case type
     - Violations: date range + barangay + violation type
     - Apprehensions: date range + barangay + violation type
     - Waste Disposal: date range + barangay
     - Electrical Incidents: date range + barangay
     - Monthly Accommodation: month/year selector
     - Annual Summary: year selector

## Validation Architecture

### Test Framework
| Property | Value |
|----------|-------|
| Framework | Pest v4 |
| Config file | phpunit.xml |
| Quick run command | `php artisan test --compact --filter=ReportTest` |
| Full suite command | `php artisan test --compact` |

### Phase Requirements -> Test Map
| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| REPT-01 | CCTV requests report generates Excel and PDF | feature | `php artisan test --compact --filter=ReportCctvRequestTest` | -- Wave 0 |
| REPT-02 | Monthly accommodation report generates PDF | feature | `php artisan test --compact --filter=ReportMonthlyAccommodationTest` | -- Wave 0 |
| REPT-03 | Violations report generates Excel and PDF | feature | `php artisan test --compact --filter=ReportViolationsTest` | -- Wave 0 |
| REPT-04 | Apprehensions report generates Excel and PDF | feature | `php artisan test --compact --filter=ReportApprehensionsTest` | -- Wave 0 |
| REPT-05 | Waste disposal report generates Excel and PDF | feature | `php artisan test --compact --filter=ReportWasteDisposalTest` | -- Wave 0 |
| REPT-06 | Annual summary report generates PDF | feature | `php artisan test --compact --filter=ReportAnnualSummaryTest` | -- Wave 0 |
| REPT-07 | Exports respect active filter set | feature | `php artisan test --compact --filter=ReportFilterTest` | -- Wave 0 |
| REPT-08 | Reports page renders with controls | feature | `php artisan test --compact --filter=ReportPageTest` | -- Wave 0 |

### Sampling Rate
- **Per task commit:** `php artisan test --compact --filter=Report`
- **Per wave merge:** `php artisan test --compact`
- **Phase gate:** Full suite green before `/gsd:verify-work`

### Wave 0 Gaps
- [ ] `tests/Feature/ReportPageTest.php` -- covers REPT-08 (page renders, authorization)
- [ ] `tests/Feature/ReportExportTest.php` -- covers REPT-01 through REPT-07 (all 7 reports generate, filters respected, audit logged)
- [ ] Framework install: `composer require barryvdh/laravel-dompdf` -- needed before PDF tests
- [ ] Update `tests/Feature/PlaceholderPageTest.php` -- remove /reports from placeholder test (it will now be a real page)

## Sources

### Primary (HIGH confidence)
- [Maatwebsite/Excel 3.1 docs](https://docs.laravel-excel.com/3.1/exports/) - WithStyles, WithDrawings, WithEvents, WithColumnWidths, ShouldAutoSize, WithCustomStartCell
- [barryvdh/laravel-dompdf GitHub](https://github.com/barryvdh/laravel-dompdf) - Installation, usage, v3.1.1 for Laravel 12
- Project codebase: 7 existing export classes, DashboardService, scopeFiltered on all models, activitylog integration

### Secondary (MEDIUM confidence)
- [PhpSpreadsheet freezePane](https://www.studentstutorial.com/php-spreadsheet/freeze-row-phpspreadsheet) - freezePane API
- [LaravelDaily Excel formatting guide](https://laraveldaily.com/post/laravel-excel-export-formatting-and-styling-cells) - AfterSheet styling patterns
- [DomPDF base64 image pattern](https://dev.to/bhaidar/efficiently-rendering-base64-images-in-laravel-pdfs-with-dompdf-16pk) - Image embedding best practice

### Tertiary (LOW confidence)
- None. All findings verified against official docs or project code.

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH - Maatwebsite/Excel already installed, barryvdh/laravel-dompdf is well-documented and explicitly supports Laravel 12
- Architecture: HIGH - All patterns derived from existing project code (export classes, DashboardService, scopeFiltered, activitylog)
- Pitfalls: HIGH - Each pitfall derives from verified library documentation or known DomPDF/PhpSpreadsheet constraints
- Code examples: HIGH - All examples verified against official docs or extracted from existing project files

**Research date:** 2026-03-08
**Valid until:** 2026-04-08 (30 days - stable libraries, no fast-moving changes expected)
