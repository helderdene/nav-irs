<?php

namespace App\Exports\Reports;

use App\Exports\Reports\Concerns\HasReportStyling;
use App\Models\CctvRequest;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;

class CctvRequestsReportExport implements FromQuery, ShouldAutoSize, WithColumnWidths, WithCustomStartCell, WithDrawings, WithEvents, WithHeadings, WithMapping, WithStyles
{
    use HasReportStyling;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public array $filters = [],
    ) {}

    public function startCell(): string
    {
        return 'A4';
    }

    public function reportTitle(): string
    {
        return 'CCTV Requests Summary Report';
    }

    public function dateRangeLabel(): string
    {
        $from = $this->filters['date_from'] ?? null;
        $to = $this->filters['date_to'] ?? null;

        if ($from && $to) {
            return date('M d, Y', strtotime($from)).' - '.date('M d, Y', strtotime($to));
        }

        return 'All Records';
    }

    public function headerRowIndex(): int
    {
        return 4;
    }

    public function query(): Builder
    {
        return CctvRequest::query()
            ->filtered($this->filters)
            ->with(['barangay', 'operator'])
            ->orderBy('request_date', 'desc');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Doc #',
            'Date',
            'Case Type',
            'Requesting Party',
            'Location',
            'Barangay',
            'Operator',
            'Result',
            'Status',
            'CSP #',
        ];
    }

    /**
     * @param  CctvRequest  $row
     * @return list<string|null>
     */
    public function map(mixed $row): array
    {
        return [
            $row->doc_number,
            $row->request_date?->format('m/d/Y'),
            $row->case_type === 'Other' ? $row->case_type_other : $row->case_type,
            $row->requesting_party,
            $row->location,
            $row->barangay?->name,
            $row->operator?->name,
            $row->result?->value,
            $row->status?->value,
            $row->csp_number,
        ];
    }

    /**
     * @return array<string, string|int>
     */
    public function summaryData(): array
    {
        $query = CctvRequest::query()->filtered($this->filters);
        $total = $query->count();
        $positive = (clone $query)->where('result', 'POSITIVE')->count();
        $negative = (clone $query)->where('result', 'NEGATIVE')->count();
        $pending = (clone $query)->where('result', 'PENDING')->count();

        return [
            'Total' => $total,
            'Positive' => $positive,
            'Negative' => $negative,
            'Pending' => $pending,
        ];
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        return [
            'A' => 15,
            'B' => 12,
            'C' => 20,
            'D' => 22,
            'E' => 25,
            'F' => 18,
            'G' => 18,
            'H' => 12,
            'I' => 14,
            'J' => 14,
        ];
    }
}
