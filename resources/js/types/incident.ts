import type { FieldSchemaEntry } from '@/types/admin';

export interface IncidentType {
    id: number;
    name: string;
    slug: string;
    icon: string;
    description: string | null;
    field_schema: FieldSchemaEntry[];
    allowed_roles: string[];
}

export interface IncidentRow {
    id: number;
    doc_number: string;
    date: string;
    time: string | null;
    location: string | null;
    notes: string | null;
    barangay: { id: number; name: string } | null;
    operator: { id: number; name: string } | null;
    operator_id: number | null;
    custom_fields: Record<string, unknown>;
    photo_urls: Record<string, string>;
    ticket_info: {
        id: number;
        tracking_number: string;
        status: string;
        department_id: number | null;
    } | null;
}

export interface SidebarCategory {
    id: number;
    name: string;
    icon: string;
    color: string;
    sort_order: number;
    incident_types: SidebarType[];
}

export interface SidebarType {
    id: number;
    name: string;
    slug: string;
    icon: string;
    sort_order: number;
}

export interface IncidentListingPageProps {
    incidents: {
        data: IncidentRow[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number;
        to: number;
    };
    incidentType: IncidentType;
    displayFields: FieldSchemaEntry[];
    filters: Record<string, string | null>;
    barangays: { id: number; name: string }[];
    operators: { id: number; name: string }[];
}
