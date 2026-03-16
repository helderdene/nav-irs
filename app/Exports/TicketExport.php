<?php

namespace App\Exports;

use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TicketExport implements FromQuery, WithHeadings, WithMapping
{
    private const INCIDENT_TYPE_LABELS = [
        'cctv_request' => 'CCTV Request',
        'violation' => 'Violation',
        'accident' => 'Accident',
        'apprehension' => 'Apprehension',
        'waste_disposal' => 'Waste Disposal',
        'electrical_incident' => 'Electrical Incident',
    ];

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public array $filters = [],
        public ?int $departmentId = null,
    ) {}

    public function query(): Builder
    {
        return Ticket::query()
            ->with(['department', 'ticketable', 'creator'])
            ->when($this->departmentId, fn ($q, $id) => $q->where('department_id', $id))
            ->when($this->filters['search'] ?? null, fn ($q, $s) => $q->where('tracking_number', 'like', "%{$s}%"))
            ->when($this->filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($this->filters['department_id'] ?? null, fn ($q, $d) => $q->where('department_id', $d))
            ->when($this->filters['date_from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($this->filters['date_to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($this->filters['incident_type'] ?? null, fn ($q, $t) => $q->where('ticketable_type', $t))
            ->orderBy('created_at', 'desc');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Tracking #',
            'Status',
            'Incident Type',
            'Department',
            'Reporter Name',
            'Created At',
            'Assigned At',
            'Resolved At',
        ];
    }

    /**
     * @param  Ticket  $row
     * @return list<string|null>
     */
    public function map(mixed $row): array
    {
        return [
            $row->tracking_number,
            ucwords(str_replace('_', ' ', $row->status->value)),
            $this->incidentTypeLabel($row->ticketable_type),
            $row->department?->name,
            $row->reporter_name,
            $row->created_at?->format('m/d/Y'),
            $row->assigned_at?->format('m/d/Y H:i'),
            $row->resolved_at?->format('m/d/Y H:i'),
        ];
    }

    private function incidentTypeLabel(string $morphType): string
    {
        return self::INCIDENT_TYPE_LABELS[$morphType] ?? ucwords(str_replace('_', ' ', $morphType));
    }
}
