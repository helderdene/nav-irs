export interface ViolationData {
    id: number;
    doc_number: string;
    violation_date: string;
    time: string | null;
    violation_type: string;
    vehicle_type: string | null;
    plate_number: string | null;
    location: string | null;
    barangay_id: number;
    barangay?: { id: number; name: string };
    operator_id: number | null;
    operator?: { id: number; name: string } | null;
    enforcer_name: string | null;
    has_ovr: boolean;
    ovr_number: string | null;
    action_taken: string | null;
    outcome: 'Resolved' | 'Unresolved' | 'Pending' | null;
    notes: string | null;
    created_by: number;
    created_at: string;
    updated_at: string;
    photo_before_url: string | null;
    photo_after_url: string | null;
    ovr_photo_url: string | null;
}

export interface ViolationPageProps {
    violations: {
        data: ViolationData[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: Record<string, string | null>;
    tab: string;
    barangays: { id: number; name: string }[];
    operators: { id: number; name: string }[];
    violationTypes: string[];
    vehicleTypes: string[];
}
