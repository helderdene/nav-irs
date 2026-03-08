<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { FileSpreadsheet } from 'lucide-vue-next';

import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface Props {
    barangays: { id: number; name: string }[];
    caseTypes: string[];
    violationTypes: string[];
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Reports & Export', href: '/reports' }];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Reports & Export" />

        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="flex items-center gap-3">
                <FileSpreadsheet class="h-6 w-6 text-cctv-blue" />
                <h1 class="text-xl font-semibold">Reports & Export</h1>
            </div>

            <p class="text-sm text-muted-foreground">
                Generate and download styled reports for all monitoring modules. Report cards with filters coming in Plan 03.
            </p>
        </div>
    </AppLayout>
</template>
