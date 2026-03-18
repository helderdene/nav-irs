export interface AdminUser {
    id: number;
    name: string;
    username: string;
    email: string;
    is_active: boolean;
    operator_id: number | null;
    operator?: { id: number; name: string } | null;
    department_id: number | null;
    department?: { id: number; name: string } | null;
    roles: { name: string }[];
    created_at: string;
}

export interface AdminOperator {
    id: number;
    name: string;
    badge_number: string;
    team: string;
    shift: string;
    is_active: boolean;
    created_at: string;
}

export interface AdminBarangay {
    id: number;
    name: string;
    captain_name: string | null;
    zone: string | null;
    is_active: boolean;
    created_at: string;
}

export interface AdminDepartment {
    id: number;
    name: string;
    abbreviation: string;
    phone: string | null;
    head_name: string | null;
    description: string | null;
    is_active: boolean;
    created_at: string;
}

export interface AdminIncidentCategory {
    id: number;
    name: string;
    icon: string;
    color: string;
    sort_order: number;
    incident_types: AdminIncidentType[];
}

export interface AdminIncidentType {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    icon: string;
    incident_category_id: number;
    sort_order: number;
    is_active: boolean;
    allowed_roles: string[];
    field_schema: FieldSchemaEntry[];
    doc_number_suffix: string | null;
    doc_number_module: string | null;
}

export interface FieldSchemaEntry {
    key: string;
    type: string;
    label: string;
    required: boolean;
    sort_order: number;
    options?: string[];
    allow_custom?: boolean;
    auto_fill_enforcer?: boolean;
    placeholder?: string;
}

export interface AuditLogEntry {
    id: number;
    log_name: string;
    event: string;
    description: string;
    causer_name: string;
    subject_type: string;
    subject_id: number | null;
    properties: {
        old?: Record<string, unknown>;
        attributes?: Record<string, unknown>;
        ip?: string;
    };
    created_at: string;
}
