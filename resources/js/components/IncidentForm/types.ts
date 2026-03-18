export type FieldSchemaEntry = {
    key: string;
    type: 'text' | 'textarea' | 'number' | 'select' | 'combobox' | 'date' | 'checkbox' | 'photo';
    label: string;
    required: boolean;
    sort_order: number;
    options?: string[];
    allow_custom?: boolean;
    auto_fill_enforcer?: boolean;
};

export type IncidentTypeData = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    icon: string;
    sort_order: number;
    field_schema: FieldSchemaEntry[];
    allowed_roles: string[];
};

export type CategoryData = {
    id: number;
    name: string;
    icon: string;
    color: string;
    sort_order: number;
    incident_types: IncidentTypeData[];
};

export type DynamicIncidentFormData = {
    incident_type_id: number | null;
    date: string;
    time: string;
    location: string;
    barangay_id: string | null;
    operator_id: string | null;
    notes: string;
    custom_fields: Record<string, string | boolean | null>;
    photos: Record<string, File | null>;
    source_type: string | null;
    reporter_name: string | null;
    reporter_phone: string | null;
};

export type PhotoSlotDef = {
    key: string;
    label: string;
    required?: boolean;
};

// Keep old types for backward compat during transition (old form still referenced by old imports)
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
