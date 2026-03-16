export interface ModuleCount {
    count: number;
    trend: number;
}

export interface ModuleCounts {
    cctvRequests: ModuleCount;
    violations: ModuleCount;
    apprehensions: ModuleCount;
    accidents: ModuleCount;
    wasteDisposals: ModuleCount;
    electricalIncidents: ModuleCount;
    total: ModuleCount;
}

export interface ChartDataPoint {
    label: string;
    count: number;
}

export interface ResultBreakdown {
    positive: number;
    negative: number;
    pending: number;
}

export interface BarangayRow {
    id: number;
    name: string;
    cctv_requests_count: number;
    violations_count: number;
    accidents_count: number;
    apprehensions_count: number;
    waste_disposals_count: number;
    electrical_incidents_count: number;
    total: number;
}

export interface OperatorRow {
    id: number;
    name: string;
    cctv_requests_count: number;
    violations_count: number;
    total: number;
    last_active: string | null;
}

export interface ActivityItem {
    id: number;
    module: string;
    event: string;
    description: string;
    causer_name: string;
    created_at: string;
    subject_type: string;
    subject_id: number;
}

export interface DashboardFilters {
    year: number;
    month: number | null;
    barangay_id: number | null;
}

export interface FilterOption {
    id: number;
    name: string;
}

export interface NeedsResolutionRow {
    id: number;
    kind: 'ticket' | 'incident';
    reference: string;
    status: string;
    incident_type_label: string;
    department_name: string | null;
    created_at: string;
    age_days: number;
    url: string | null;
}

export interface DashboardProps {
    greeting: string;
    userName: string;
    currentDate: string;
    filters: DashboardFilters;
    availableYears: number[];
    barangays: FilterOption[];
    dashboardCounts: ModuleCounts;
    monthlyRequests: number[];
    resultBreakdown: ResultBreakdown;
    topCaseTypes: ChartDataPoint[];
    violationsByType: ChartDataPoint[];
    barangayBreakdown: BarangayRow[];
    operatorPerformance: OperatorRow[];
    recentActivity: ActivityItem[];
    ticketSummary: import('@/types/ticket').TicketSummary;
    departmentPerformance: import('@/types/ticket').DepartmentPerformanceRow[];
    needsResolution: NeedsResolutionRow[];
}
