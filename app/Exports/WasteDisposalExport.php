<?php

namespace App\Exports;

use App\Models\WasteDisposal;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class WasteDisposalExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public array $filters = [],
    ) {}

    public function query(): Builder
    {
        return WasteDisposal::query()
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
            'Cleanup',
            'Operator',
        ];
    }

    /**
     * @param  WasteDisposal  $row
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
            $row->cleanup_at ? $row->cleanup_at->format('m/d/Y H:i') : 'Pending',
            $row->operator?->name,
        ];
    }
}
