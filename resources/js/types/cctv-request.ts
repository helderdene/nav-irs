export interface CctvRequestData {
    id: number;
    doc_number: string;
    request_date: string;
    case_type: string;
    case_type_other: string | null;
    requesting_party: string;
    location: string | null;
    barangay_id: number;
    barangay?: { id: number; name: string };
    operator_id: number | null;
    operator?: { id: number; name: string } | null;
    result: 'POSITIVE' | 'NEGATIVE' | 'PENDING';
    remarks: string | null;
    status: 'open' | 'for_approval' | 'approved' | 'closed';
    csp_number: string | null;
    approved_by: number | null;
    approved_at: string | null;
    created_by: number;
    created_at: string;
    updated_at: string;
}

export interface CctvRequestPageProps {
    requests: {
        data: CctvRequestData[];
        links: Record<string, string | null>;
        meta: {
            current_page: number;
            last_page: number;
            per_page: number;
            total: number;
            from: number | null;
            to: number | null;
        };
    };
    filters: Record<string, string | null>;
    barangays: { id: number; name: string }[];
    operators: { id: number; name: string }[];
    caseTypes: string[];
    userOperatorId: number | null;
}
