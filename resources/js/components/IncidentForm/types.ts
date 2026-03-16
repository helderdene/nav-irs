export type IncidentFormData = {
    incident_type: string | null;
    doc_number: string | null;
    date: string;
    time: string;
    location: string;
    barangay_id: string | null;
    operator_id: string | null;
    notes: string;
    case_type: string | null;
    case_type_other: string | null;
    requesting_party: string | null;
    result: string | null;
    violation_type: string | null;
    vehicle_type: string | null;
    plate_number: string | null;
    has_ovr: boolean | null;
    ctpmo_name: string | null;
    ovr_number: string | null;
    action_taken: string | null;
    outcome: string | null;
    party_type: string | null;
    vehicles: string | null;
    ticket_number: string | null;
    cleanup_datetime: string | null;
    cenro_notes: string | null;
    photo_scene: File | null;
    photo_before: File | null;
    photo_after: File | null;
    photo_ovr: File | null;
    source_type: string | null;
    reporter_name: string | null;
    reporter_phone: string | null;
};

export type TypeConfigEntry = {
    label: string;
    suffix: string;
    hasOvr: boolean | null;
    step3Label: string;
    submitLabel: string;
};

export type PhotoSlotDef = {
    key: string;
    label: string;
    required?: boolean;
};
