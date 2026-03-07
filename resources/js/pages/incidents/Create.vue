<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

defineProps<{
    operators: { id: number; name: string; team: string }[];
    barangays: { id: number; name: string }[];
    docNumbers: Record<string, string>;
    allowedTypes: string[];
    caseTypes: string[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Log Incident', href: '/incidents/create' }];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Log Incident" />
        <div class="mx-auto max-w-4xl p-4">
            <p>Incident form placeholder (Plan 05-02 will implement the full wizard).</p>
        </div>
    </AppLayout>
</template>
