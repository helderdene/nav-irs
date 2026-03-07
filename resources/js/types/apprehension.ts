export interface ApprehensionData {
    id: number;
    doc_number: string;
    apprehension_date: string;
    time: string | null;
    violation_type: string;
    vehicle_type: string | null;
    plate_number: string | null;
    ovr_number: string | null;
    location: string | null;
    barangay_id: number;
    barangay?: { id: number; name: string };
    operator_id: number | null;
    operator?: { id: number; name: string } | null;
    ctpmo_name: string | null;
    notes: string | null;
    created_by: number;
    created_at: string;
    updated_at: string;
    scene_photo_url: string | null;
    ovr_photo_url: string | null;
}

export interface ApprehensionPageProps {
    apprehensions: {
        data: ApprehensionData[];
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
    violationTypes: string[];
    vehicleTypes: string[];
}
