export interface ElectricalIncidentData {
    id: number;
    doc_number: string;
    incident_date: string;
    time: string | null;
    location: string | null;
    barangay_id: number;
    barangay?: { id: number; name: string };
    operator_id: number | null;
    operator?: { id: number; name: string } | null;
    action_taken: string | null;
    notes: string | null;
    created_by: number;
    created_at: string;
    updated_at: string;
    photo_url: string | null;
}

export interface ElectricalIncidentPageProps {
    electricalIncidents: {
        data: ElectricalIncidentData[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: Record<string, string | null>;
    barangays: { id: number; name: string }[];
    operators: { id: number; name: string }[];
}
