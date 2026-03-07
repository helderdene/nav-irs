<?php

namespace App\Exports;

use App\Models\Accident;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AccidentExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public array $filters = [],
    ) {}

    public function query(): Builder
    {
        return Accident::query()
            ->filtered($this->filters)
            ->with(['barangay', 'operator'])
            ->orderBy('accident_date', 'desc');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Doc #',
            'Date',
            'Party Type',
            'Vehicles Involved',
            'Location',
            'Barangay',
            'OVR #',
            'Operator',
        ];
    }

    /**
     * @param  Accident  $row
     * @return list<string|null>
     */
    public function map(mixed $row): array
    {
        return [
            $row->doc_number,
            $row->accident_date?->format('m/d/Y'),
            $row->party_type->value,
            $row->vehicles_involved,
            $row->location,
            $row->barangay?->name,
            $row->ovr_number,
            $row->operator?->name,
        ];
    }
}
