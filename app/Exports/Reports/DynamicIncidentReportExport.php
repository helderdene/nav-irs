<?php

namespace App\Exports\Reports;

use App\Exports\Reports\Concerns\HasReportStyling;
use App\Models\Incident;
use App\Models\IncidentType;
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

class DynamicIncidentReportExport implements FromQuery, ShouldAutoSize, WithColumnWidths, WithCustomStartCell, WithDrawings, WithEvents, WithHeadings, WithMapping, WithStyles
{
    use HasReportStyling;

    /** @var list<array{key: string, label: string, type: string}> */
    private array $customFields;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public IncidentType $incidentType,
        public array $filters = [],
    ) {
        $this->customFields = collect($this->incidentType->field_schema ?? [])
            ->filter(fn (array $f) => $f['type'] !== 'photo')
            ->sortBy('sort_order')
            ->values()
            ->all();
    }

    public function startCell(): string
    {
        return 'A4';
    }

    public function reportTitle(): string
    {
        return $this->incidentType->name.' Report';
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
        return Incident::query()
            ->where('incident_type_id', $this->incidentType->id)
            ->filtered($this->filters)
            ->with(['barangay', 'operator'])
            ->orderBy('date', 'desc');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        $shared = ['Doc #', 'Date', 'Time', 'Location', 'Barangay', 'Operator', 'Notes'];
        $custom = array_map(fn (array $f) => $f['label'], $this->customFields);

        return [...$shared, ...$custom];
    }

    /**
     * @param  Incident  $row
     * @return list<string|null>
     */
    public function map(mixed $row): array
    {
        $shared = [
            $row->doc_number,
            $row->date?->format('m/d/Y'),
            $row->time,
            $row->location,
            $row->barangay?->name,
            $row->operator?->name,
            $row->notes,
        ];

        $custom = array_map(
            fn (array $f) => $this->formatFieldValue($row->custom_fields[$f['key']] ?? null, $f['type']),
            $this->customFields,
        );

        return [...$shared, ...$custom];
    }

    /**
     * Format a custom field value for display in the export.
     */
    private function formatFieldValue(mixed $value, string $type): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return match ($type) {
            'checkbox' => $value ? 'Yes' : 'No',
            'date' => is_string($value) ? date('m/d/Y', strtotime($value)) : (string) $value,
            default => (string) $value,
        };
    }

    /**
     * @return array<string, string|int>
     */
    public function summaryData(): array
    {
        $total = Incident::query()
            ->where('incident_type_id', $this->incidentType->id)
            ->filtered($this->filters)
            ->count();

        return ['Total Records' => $total];
    }

    /**
     * @return array<string, int>
     */
    public function columnWidths(): array
    {
        return [
            'A' => 15,
            'B' => 12,
            'C' => 10,
            'D' => 25,
            'E' => 18,
            'F' => 18,
            'G' => 20,
        ];
    }
}
