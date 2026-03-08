export interface WasteDisposalData {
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
    cenro_notes: string | null;
    cleanup_at: string | null;
    notes: string | null;
    created_by: number;
    created_at: string;
    updated_at: string;
    photo_before_url: string | null;
    photo_after_url: string | null;
}

export interface WasteDisposalPageProps {
    wasteDisposals: {
        data: WasteDisposalData[];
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
