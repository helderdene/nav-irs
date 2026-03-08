<?php

namespace App\Exports;

use App\Models\ElectricalIncident;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ElectricalIncidentExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public array $filters = [],
    ) {}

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
            $row->operator?->name,
        ];
    }
}
