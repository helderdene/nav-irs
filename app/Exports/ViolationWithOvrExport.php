<?php

namespace App\Exports;

use App\Models\Violation;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ViolationWithOvrExport implements FromQuery, WithHeadings, WithMapping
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
            ->where('has_ovr', true)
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
            'Enforcer',
            'OVR #',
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
            $row->ovr_number,
            $row->operator?->name,
        ];
    }
}
