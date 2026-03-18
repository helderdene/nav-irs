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

class MonthlyAccommodationReportExport implements FromArray, ShouldAutoSize, WithColumnWidths, WithCustomStartCell, WithDrawings, WithEvents, WithHeadings, WithStyles
{
    use HasReportStyling;

    /** @var array<string, int> */
    private array $moduleCounts;

    /** @var array<string, string> */
    private array $typeLabels;

    public function __construct(
        public int $year,
        public int $month,
    ) {
        $reportService = app(ReportService::class);
        $this->moduleCounts = $reportService->getMonthlyModuleCounts($year, $month);
        $this->typeLabels = $reportService->getActiveTypeLabels();
    }

    public function startCell(): string
    {
        return 'A4';
    }

    public function reportTitle(): string
    {
        return 'Monthly Accommodation Report';
    }

    public function dateRangeLabel(): string
    {
        $monthName = date('F', mktime(0, 0, 0, $this->month, 1));

        return "Month of {$monthName} {$this->year}";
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
            'Module',
            'Total Records',
        ];
    }

    /**
     * @return list<list<string|int>>
     */
    public function array(): array
    {
        $rows = [];

        foreach ($this->typeLabels as $slug => $label) {
            $rows[] = [
                $label,
                $this->moduleCounts[$slug] ?? 0,
            ];
        }

        $rows[] = [
            'TOTAL',
            $this->moduleCounts['total'] ?? 0,
        ];

        return $rows;
    }

    /**
     * @return array<string, string|int>
     */
    public function summaryData(): array
    {
        return [
            'Grand Total' => $this->moduleCounts['total'] ?? 0,
        ];
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        return [
            'A' => 30,
            'B' => 18,
        ];
    }
}
