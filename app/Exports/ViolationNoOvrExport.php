<?php

namespace App\Exports;

use App\Models\Violation;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ViolationNoOvrExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public array $filters = [],
    ) {}

    public function query(): Builder
    {
        return Violation::query()
            ->where('has_ovr', false)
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
            'Violation Type',
            'Vehicle Type',
            'Plate #',
            'Location',
            'Barangay',
            'Outcome',
            'Action Taken',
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
            $row->outcome?->value,
            $row->action_taken,
            $row->operator?->name,
        ];
    }
}
