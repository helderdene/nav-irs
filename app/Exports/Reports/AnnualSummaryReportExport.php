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

    public function __construct(
        public int $year,
    ) {
        $reportService = app(ReportService::class);
        $this->annualData = $reportService->getAnnualModuleCounts($year);
        $this->annualTotals = $reportService->getAnnualTotals($year);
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
        return [
            'Month',
            'CCTV Requests',
            'Violations',
            'Apprehensions',
            'Accidents',
            'Waste Disposal',
            'Electrical',
            'Total',
        ];
    }

    /**
     * @return list<list<string|int>>
     */
    public function array(): array
    {
        $rows = [];

        foreach ($this->annualData as $monthRow) {
            $rows[] = [
                $monthRow['month'],
                $monthRow['cctvRequests'],
                $monthRow['violations'],
                $monthRow['apprehensions'],
                $monthRow['accidents'],
                $monthRow['wasteDisposals'],
                $monthRow['electricalIncidents'],
                $monthRow['total'],
            ];
        }

        // Year totals row
        $rows[] = [
            'TOTAL',
            $this->annualTotals['cctvRequests'],
            $this->annualTotals['violations'],
            $this->annualTotals['apprehensions'],
            $this->annualTotals['accidents'],
            $this->annualTotals['wasteDisposals'],
            $this->annualTotals['electricalIncidents'],
            $this->annualTotals['total'],
        ];

        return $rows;
    }

    /**
     * @return array<string, string|int>
     */
    public function summaryData(): array
    {
        return [
            'CCTV Requests' => $this->annualTotals['cctvRequests'],
            'Violations' => $this->annualTotals['violations'],
            'Apprehensions' => $this->annualTotals['apprehensions'],
            'Accidents' => $this->annualTotals['accidents'],
            'Waste Disposal' => $this->annualTotals['wasteDisposals'],
            'Electrical' => $this->annualTotals['electricalIncidents'],
            'Grand Total' => $this->annualTotals['total'],
        ];
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        return [
            'A' => 14,
            'B' => 16,
            'C' => 14,
            'D' => 16,
            'E' => 12,
            'F' => 16,
            'G' => 12,
            'H' => 10,
        ];
    }
}
