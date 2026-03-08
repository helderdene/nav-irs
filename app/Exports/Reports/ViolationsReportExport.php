<?php

namespace App\Exports\Reports;

use App\Exports\Reports\Concerns\HasReportStyling;
use App\Models\Violation;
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

class ViolationsReportExport implements FromQuery, ShouldAutoSize, WithColumnWidths, WithCustomStartCell, WithDrawings, WithEvents, WithHeadings, WithMapping, WithStyles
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
        return 'Violations Report';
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
        return Violation::query()
            ->filtered($this->filters)
            ->with(['barangay', 'operator'])
            ->orderBy('violation_date', 'desc');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Doc #',
            'Date',
            'Type',
            'Vehicle',
            'Plate #',
            'Location',
            'Barangay',
            'Enforcer',
            'OVR Status',
            'OVR #',
            'Action Taken',
            'Outcome',
            'Operator',
        ];
    }

    /**
     * @param  Violation  $row
     * @return list<string|null>
     */
    public function map(mixed $row): array
    {
        return [
            $row->doc_number,
            $row->violation_date?->format('m/d/Y'),
            $row->violation_type,
            $row->vehicle_type,
            $row->plate_number,
            $row->location,
            $row->barangay?->name,
            $row->enforcer_name,
            $row->has_ovr ? 'With OVR' : 'Without OVR',
            $row->has_ovr ? $row->ovr_number : '-',
            $row->action_taken ?? '-',
            $row->outcome?->value ?? '-',
            $row->operator?->name,
        ];
    }

    /**
     * @return array<string, string|int>
     */
    public function summaryData(): array
    {
        $query = Violation::query()->filtered($this->filters);
        $total = $query->count();
        $withOvr = (clone $query)->where('has_ovr', true)->count();
        $withoutOvr = (clone $query)->where('has_ovr', false)->count();

        return [
            'Total' => $total,
            'With OVR' => $withOvr,
            'Without OVR' => $withoutOvr,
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
            'D' => 15,
            'E' => 12,
            'F' => 25,
            'G' => 18,
            'H' => 18,
            'I' => 14,
            'J' => 14,
            'K' => 20,
            'L' => 14,
            'M' => 18,
        ];
    }
}
