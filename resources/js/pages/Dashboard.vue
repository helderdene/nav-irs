<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

import ActivityFeed from '@/components/dashboard/ActivityFeed.vue';
import BarangayTable from '@/components/dashboard/BarangayTable.vue';
import DashboardFilters from '@/components/dashboard/DashboardFilters.vue';
import DashboardHeader from '@/components/dashboard/DashboardHeader.vue';
import DepartmentPerformance from '@/components/dashboard/DepartmentPerformance.vue';
import IncidentsByTypeChart from '@/components/dashboard/IncidentsByTypeChart.vue';
import MonthlyTrendChart from '@/components/dashboard/MonthlyTrendChart.vue';
import OperatorTable from '@/components/dashboard/OperatorTable.vue';
import SummaryCards from '@/components/dashboard/SummaryCards.vue';
import TicketSummaryCards from '@/components/dashboard/TicketSummaryCards.vue';
import UnresolvedTickets from '@/components/dashboard/UnresolvedTickets.vue';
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
                :incident-categories="incidentCategories"
                :incident-types="incidentTypes"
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
            <UnresolvedTickets :data="needsResolution" />

            <!-- Row 1: Summary Cards -->
            <SummaryCards :type-counts="typeCounts" />

            <!-- Row 2: 70/30 chart grid -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-[7fr_3fr]">
                <MonthlyTrendChart
                    :data="monthlyTrend"
                    :type-counts="typeCounts"
                />
                <IncidentsByTypeChart :data="incidentsByType" />
            </div>

            <!-- Row 3: 50/50 grid -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <BarangayTable :data="barangayBreakdown" />
                <OperatorTable :data="operatorPerformance" />
            </div>

            <!-- Row 4: Activity Feed -->
            <ActivityFeed :data="recentActivity" />
        </div>
    </AppLayout>
</template>
