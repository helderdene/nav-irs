export interface TicketData {
    id: number;
    tracking_number: string;
    status: string;
    incident_type_label: string;
    ticketable_type: string;
    ticketable_id: number;
    department: { id: number; name: string; abbreviation: string } | null;
    reporter_name: string | null;
    reporter_phone: string | null;
    source_type: string | null;
    created_at: string;
}

export interface TimelineEntry {
    id: number;
    from_status: string | null;
    to_status: string;
    note: string | null;
    changed_by_name: string;
    created_at: string;
}

export interface SmsLogEntry {
    id: number;
    status: 'queued' | 'sent' | 'failed';
    message: string;
    phone: string;
    error_message: string | null;
    sent_at: string | null;
    created_at: string;
}

export interface TicketDetail extends TicketData {
    resolution_notes: string | null;
    assigned_at: string | null;
    resolved_at: string | null;
    closed_at: string | null;
    creator: { id: number; name: string } | null;
    timeline: TimelineEntry[];
}

export interface TicketSummary {
    open: number;
    assigned: number;
    in_progress: number;
    avg_resolution_hours: number;
}

export interface DepartmentPerformanceRow {
    id: number;
    name: string;
    assigned_count: number;
    resolved_count: number;
    avg_resolution_hours: number | null;
}
