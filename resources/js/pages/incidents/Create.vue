<script setup lang="ts">
import IncidentForm from '@/components/IncidentForm/IncidentForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';

const props = defineProps<{
    operators: { id: number; name: string; team: string }[];
    barangays: { id: number; name: string }[];
    docNumbers: Record<string, string>;
    allowedTypes: string[];
    caseTypes: string[];
    enforcerNames: string[];
    sourceTypeOptions: { value: string; label: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Log Incident', href: '/incidents/create' }];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Log Incident" />
        <div class="mx-auto max-w-4xl p-4">
            <IncidentForm v-bind="props" />
        </div>
    </AppLayout>
</template>
