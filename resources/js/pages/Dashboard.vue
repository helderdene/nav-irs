<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

import DashboardFilters from '@/components/dashboard/DashboardFilters.vue';
import DashboardHeader from '@/components/dashboard/DashboardHeader.vue';
import MonthlyRequestsChart from '@/components/dashboard/MonthlyRequestsChart.vue';
import ResultBreakdownChart from '@/components/dashboard/ResultBreakdownChart.vue';
import SummaryCards from '@/components/dashboard/SummaryCards.vue';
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

            <!-- Row 1: Summary Cards -->
            <SummaryCards :module-counts="moduleCounts" />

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
                <!-- OperatorTable will be added in Plan 09-03 -->
                <div
                    class="rounded-xl border bg-white p-4 text-sm text-muted-foreground"
                >
                    Operator Performance (loading...)
                </div>
            </div>

            <!-- Row 4: 50/50 grid -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <!-- BarangayTable will be added in Plan 09-03 -->
                <div
                    class="rounded-xl border bg-white p-4 text-sm text-muted-foreground"
                >
                    Incidents by Barangay (loading...)
                </div>
                <!-- ActivityFeed will be added in Plan 09-03 -->
                <div
                    class="rounded-xl border bg-white p-4 text-sm text-muted-foreground"
                >
                    Recent Activity (loading...)
                </div>
            </div>
        </div>
    </AppLayout>
</template>
