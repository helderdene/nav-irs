export interface TypeCount {
    id: number;
    name: string;
    icon: string;
    color: string;
    count: number;
    trend: number;
}

export interface MonthlyTrendData {
    month: string;
    counts_by_type: Record<number, number>;
}

export interface ChartDataPoint {
    label: string;
    count: number;
    color: string;
}

export interface BarangayRow {
    id: number;
    name: string;
    total: number;
    type_breakdown: { name: string; count: number }[];
}

export interface OperatorRow {
    id: number;
    name: string;
    total: number;
    last_active: string | null;
}

export interface ActivityItem {
    id: number;
    event: string;
    description: string;
    causer_name: string;
    created_at: string;
    type_name: string;
    type_color: string;
    type_slug: string;
}

export interface DashboardFilters {
    year: number;
    month: number | null;
    barangay_id: number | null;
    incident_type_id: number | null;
    incident_category_id: number | null;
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
    incidentTypes: FilterOption[];
    incidentCategories: FilterOption[];
    typeCounts: TypeCount[];
    monthlyTrend: MonthlyTrendData[];
    incidentsByType: ChartDataPoint[];
    barangayBreakdown: BarangayRow[];
    operatorPerformance: OperatorRow[];
    recentActivity: ActivityItem[];
    ticketSummary: import('@/types/ticket').TicketSummary;
    departmentPerformance: import('@/types/ticket').DepartmentPerformanceRow[];
    needsResolution: NeedsResolutionRow[];
}
