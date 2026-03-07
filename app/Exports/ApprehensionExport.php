<?php

namespace App\Exports;

use App\Models\Apprehension;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ApprehensionExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public array $filters = [],
    ) {}

    public function query(): Builder
    {
        return Apprehension::query()
            ->filtered($this->filters)
            ->with(['barangay', 'operator'])
            ->orderBy('apprehension_date', 'desc');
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
            'CTPMO Officer',
            'OVR #',
            'Operator',
        ];
    }

    /**
     * @param  Apprehension  $row
     * @return list<string|null>
     */
    public function map(mixed $row): array
    {
        return [
            $row->doc_number,
            $row->apprehension_date?->format('m/d/Y'),
            $row->violation_type,
            $row->vehicle_type,
            $row->plate_number,
            $row->location,
            $row->barangay?->name,
            $row->ctpmo_name,
            $row->ovr_number,
            $row->operator?->name,
        ];
    }
}
