<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import IncidentForm from '@/components/IncidentForm/IncidentForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { CategoryData } from '@/components/IncidentForm/types';

const props = defineProps<{
    categories: CategoryData[];
    operators: { id: number; name: string; team: string }[];
    barangays: { id: number; name: string }[];
    sourceTypeOptions: { value: string; label: string }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Log Incident', href: '/incidents/create' },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Log Incident" />
        <div class="mx-auto max-w-4xl p-4">
            <IncidentForm
                :categories="props.categories"
                :operators="props.operators"
                :barangays="props.barangays"
                :source-type-options="props.sourceTypeOptions"
            />
        </div>
    </AppLayout>
</template>
