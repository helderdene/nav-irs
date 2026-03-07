<?php

namespace App\Exports;

use App\Models\CctvRequest;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CctvRequestExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public array $filters = [],
    ) {}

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
}
