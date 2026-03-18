<?php

namespace App\Exports\Reports;

use App\Exports\Reports\Concerns\HasReportStyling;
use App\Services\ReportService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;

class AnnualSummaryReportExport implements FromArray, ShouldAutoSize, WithColumnWidths, WithCustomStartCell, WithDrawings, WithEvents, WithHeadings, WithStyles
{
    use HasReportStyling;

    /** @var list<array<string, string|int>> */
    private array $annualData;

    /** @var array<string, int> */
    private array $annualTotals;

    /** @var array<string, string> */
    private array $typeLabels;

    public function __construct(
        public int $year,
    ) {
        $reportService = app(ReportService::class);
        $this->annualData = $reportService->getAnnualModuleCounts($year);
        $this->annualTotals = $reportService->getAnnualTotals($year);
        $this->typeLabels = $reportService->getActiveTypeLabels();
    }

    public function startCell(): string
    {
        return 'A4';
    }

    public function reportTitle(): string
    {
        return "Annual Summary Report - {$this->year}";
    }

    public function dateRangeLabel(): string
    {
        return "January - December {$this->year}";
    }

    public function headerRowIndex(): int
    {
        return 4;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        $typeNames = array_values($this->typeLabels);

        return ['Month', ...$typeNames, 'Total'];
    }

    /**
     * @return list<list<string|int>>
     */
    public function array(): array
    {
        $slugs = array_keys($this->typeLabels);
        $rows = [];

        foreach ($this->annualData as $monthRow) {
            $row = [$monthRow['month']];

            foreach ($slugs as $slug) {
                $row[] = $monthRow[$slug] ?? 0;
            }

            $row[] = $monthRow['total'];
            $rows[] = $row;
        }

        // Year totals row
        $totalsRow = ['TOTAL'];

        foreach ($slugs as $slug) {
            $totalsRow[] = $this->annualTotals[$slug] ?? 0;
        }

        $totalsRow[] = $this->annualTotals['total'] ?? 0;
        $rows[] = $totalsRow;

        return $rows;
    }

    /**
     * @return array<string, string|int>
     */
    public function summaryData(): array
    {
        $summary = [];

        foreach ($this->typeLabels as $slug => $label) {
            $summary[$label] = $this->annualTotals[$slug] ?? 0;
        }

        $summary['Grand Total'] = $this->annualTotals['total'] ?? 0;

        return $summary;
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        return [
            'A' => 14,
        ];
    }
}
