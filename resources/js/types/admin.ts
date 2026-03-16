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
