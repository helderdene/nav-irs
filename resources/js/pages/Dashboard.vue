<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

import ActivityFeed from '@/components/dashboard/ActivityFeed.vue';
import BarangayTable from '@/components/dashboard/BarangayTable.vue';
import DashboardFilters from '@/components/dashboard/DashboardFilters.vue';
import DashboardHeader from '@/components/dashboard/DashboardHeader.vue';
import DepartmentPerformance from '@/components/dashboard/DepartmentPerformance.vue';
import UnresolvedTickets from '@/components/dashboard/UnresolvedTickets.vue';
import MonthlyRequestsChart from '@/components/dashboard/MonthlyRequestsChart.vue';
import OperatorTable from '@/components/dashboard/OperatorTable.vue';
import ResultBreakdownChart from '@/components/dashboard/ResultBreakdownChart.vue';
import SummaryCards from '@/components/dashboard/SummaryCards.vue';
import TicketSummaryCards from '@/components/dashboard/TicketSummaryCards.vue';
import TopCaseTypesChart from '@/components/dashboard/TopCaseTypesChart.vue';
import ViolationsByTypeChart from '@/components/dashboard/ViolationsByTypeChart.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';
import type { DashboardProps } from '@/types/dashboard';

defineProps<DashboardProps>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
    },
];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-4 md:p-6">
            <!-- Page Header -->
            <DashboardHeader
                :greeting="greeting"
                :user-name="userName"
                :current-date="currentDate"
            />

            <!-- Filter Bar -->
            <DashboardFilters
                :filters="filters"
                :available-years="availableYears"
                :barangays="barangays"
            />

            <!-- Ticketing Section -->
            <div class="space-y-4 rounded-xl border bg-muted/20 p-4">
                <h2 class="text-sm font-semibold text-muted-foreground">
                    Ticketing
                </h2>
                <TicketSummaryCards :summary="ticketSummary" />
                <DepartmentPerformance
                    v-if="departmentPerformance.length > 0"
                    :data="departmentPerformance"
                />
            </div>

            <!-- Needs Resolution -->
            <UnresolvedTickets :data="unresolvedTickets" />

            <!-- Row 1: Module Summary Cards -->
            <SummaryCards :module-counts="dashboardCounts" />

            <!-- Row 2: 70/30 grid -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-[7fr_3fr]">
                <MonthlyRequestsChart :data="monthlyRequests" />
                <div class="flex flex-col gap-4">
                    <ResultBreakdownChart
                        :positive="resultBreakdown.positive"
                        :negative="resultBreakdown.negative"
                        :pending="resultBreakdown.pending"
                    />
                    <TopCaseTypesChart :data="topCaseTypes" />
                </div>
            </div>

            <!-- Row 3: 50/50 grid -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <ViolationsByTypeChart :data="violationsByType" />
                <OperatorTable :data="operatorPerformance" />
            </div>

            <!-- Row 4: 50/50 grid -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <BarangayTable :data="barangayBreakdown" />
                <ActivityFeed :data="recentActivity" />
            </div>

        </div>
    </AppLayout>
</template>
