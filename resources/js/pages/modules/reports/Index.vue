<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { FileSpreadsheet } from 'lucide-vue-next';
import { computed } from 'vue';

import {
    monthlyAccommodation,
    annualSummary,
} from '@/actions/App/Http/Controllers/ReportController';
import ReportCard from '@/components/ReportCard.vue';
import type { ReportDefinition } from '@/components/ReportCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface IncidentTypeReport {
    id: number;
    name: string;
    slug: string;
    icon: string;
    category: { id: number; name: string; color: string } | null;
}

interface Props {
    incidentTypes: IncidentTypeReport[];
    barangays: { id: number; name: string }[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Reports & Export', href: '/reports' },
];

const typeReports = computed<ReportDefinition[]>(() =>
    props.incidentTypes.map((type) => ({
        key: type.slug,
        name: type.name + ' Report',
        description: 'Export ' + type.name + ' incidents',
        routeUrl: '/reports/' + type.slug + '/export',
        filters: ['dateRange', 'barangay'] as ReportDefinition['filters'],
    })),
);

const aggregateReports: ReportDefinition[] = [
    {
        key: 'monthly-accommodation',
        name: 'Monthly Accommodation Report',
        description:
            'Monthly summary across all incident types for government reporting',
        routeUrl: monthlyAccommodation.url(),
        filters: ['monthYear'],
    },
    {
        key: 'annual-summary',
        name: 'Annual Summary Report',
        description: 'Full-year summary across all incident types',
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
                    Generate formatted reports for all incident types
                </p>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                <ReportCard
                    v-for="report in typeReports"
                    :key="report.key"
                    :report="report"
                    :barangays="props.barangays"
                />
                <ReportCard
                    v-for="report in aggregateReports"
                    :key="report.key"
                    :report="report"
                    :barangays="props.barangays"
                />
            </div>
        </div>
    </AppLayout>
</template>
