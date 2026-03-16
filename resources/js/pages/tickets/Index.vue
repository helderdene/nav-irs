<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{
    tickets: object;
    filters: Record<string, string | null>;
    canSeePhone: boolean;
    departments: { id: number; name: string }[];
    statuses: { value: string; label: string }[];
    incidentTypes: { value: string; label: string }[];
    enforcerNoDepartment: boolean;
}>();
</script>

<template>
    <div>
        <Head title="Tickets" />
        <p>Ticket list page placeholder</p>
    </div>
</template>
