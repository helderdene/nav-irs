<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { FileSpreadsheet } from 'lucide-vue-next';

import ReportCard from '@/components/ReportCard.vue';
import type { ReportDefinition } from '@/components/ReportCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import {
    cctvRequests,
    violations,
    apprehensions,
    wasteDisposal,
    electricalIncidents,
    monthlyAccommodation,
    annualSummary,
} from '@/actions/App/Http/Controllers/ReportController';

interface Props {
    barangays: { id: number; name: string }[];
    caseTypes: string[];
    violationTypes: string[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Reports & Export', href: '/reports' }];

const reports: ReportDefinition[] = [
    {
        key: 'cctv-requests',
        name: 'CCTV Requests Summary',
        description: 'Summary of all CCTV footage requests with result breakdown',
        routeUrl: cctvRequests.url(),
        filters: ['dateRange', 'barangay', 'caseType'],
    },
    {
        key: 'violations',
        name: 'Violations Report',
        description: 'Combined traffic violations report (with and without OVR)',
        routeUrl: violations.url(),
        filters: ['dateRange', 'barangay', 'violationType'],
    },
    {
        key: 'apprehensions',
        name: 'Apprehensions Report',
        description: 'Formal apprehensions with enforcer and citation details',
        routeUrl: apprehensions.url(),
        filters: ['dateRange', 'barangay'],
    },
    {
        key: 'waste-disposal',
        name: 'Waste Disposal Log',
        description: 'Illegal waste disposal incidents with cleanup status',
        routeUrl: wasteDisposal.url(),
        filters: ['dateRange', 'barangay'],
    },
    {
        key: 'electrical-incidents',
        name: 'Electrical Incidents Report',
        description: 'Electrical incident records and actions taken',
        routeUrl: electricalIncidents.url(),
        filters: ['dateRange', 'barangay'],
    },
    {
        key: 'monthly-accommodation',
        name: 'Monthly Accommodation Report',
        description: 'Monthly summary across all modules for government reporting',
        routeUrl: monthlyAccommodation.url(),
        filters: ['monthYear'],
    },
    {
        key: 'annual-summary',
        name: 'Annual Summary Report',
        description: 'Full-year summary across all modules',
        routeUrl: annualSummary.url(),
        filters: ['year'],
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Reports & Export" />

        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
            <div>
                <div class="flex items-center gap-3">
                    <FileSpreadsheet class="h-6 w-6 text-cctv-blue" />
                    <h1 class="text-xl font-semibold">Reports & Export</h1>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">
                    Generate formatted reports across all modules
                </p>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                <ReportCard
                    v-for="report in reports"
                    :key="report.key"
                    :report="report"
                    :barangays="props.barangays"
                    :case-types="props.caseTypes"
                    :violation-types="props.violationTypes"
                />
            </div>
        </div>
    </AppLayout>
</template>
