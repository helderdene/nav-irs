<?php

namespace App\Exports\Reports;

use App\Exports\Reports\Concerns\HasReportStyling;
use App\Models\ElectricalIncident;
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

class ElectricalIncidentsReportExport implements FromQuery, ShouldAutoSize, WithColumnWidths, WithCustomStartCell, WithDrawings, WithEvents, WithHeadings, WithMapping, WithStyles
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
        return 'Electrical Incidents Report';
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
        return ElectricalIncident::query()
            ->filtered($this->filters)
            ->with(['barangay', 'operator'])
            ->orderBy('incident_date', 'desc');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Doc #',
            'Date',
            'Location',
            'Barangay',
            'Action Taken',
            'Notes',
            'Operator',
        ];
    }

    /**
     * @param  ElectricalIncident  $row
     * @return list<string|null>
     */
    public function map(mixed $row): array
    {
        return [
            $row->doc_number,
            $row->incident_date?->format('m/d/Y'),
            $row->location,
            $row->barangay?->name,
            $row->action_taken,
            $row->notes ?? '-',
            $row->operator?->name,
        ];
    }

    /**
     * @return array<string, string|int>
     */
    public function summaryData(): array
    {
        $total = ElectricalIncident::query()->filtered($this->filters)->count();

        return [
            'Total' => $total,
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
            'C' => 25,
            'D' => 18,
            'E' => 22,
            'F' => 22,
            'G' => 18,
        ];
    }
}
