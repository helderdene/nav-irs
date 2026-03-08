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

    public function __construct(
        public int $year,
        public int $month,
    ) {
        $this->moduleCounts = app(ReportService::class)->getMonthlyModuleCounts($year, $month);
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
        $reportService = app(ReportService::class);
        $rows = [];

        foreach ($this->moduleCounts as $key => $count) {
            if ($key === 'total') {
                continue;
            }

            $rows[] = [
                $reportService->getModuleLabel($key),
                $count,
            ];
        }

        $rows[] = [
            'TOTAL',
            $this->moduleCounts['total'],
        ];

        return $rows;
    }

    /**
     * @return array<string, string|int>
     */
    public function summaryData(): array
    {
        return [
            'Grand Total' => $this->moduleCounts['total'],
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
