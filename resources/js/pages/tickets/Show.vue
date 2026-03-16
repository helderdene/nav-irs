<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{
    ticket: object;
    timeline: object[];
    canSeePhone: boolean;
    canAssign: boolean;
    canTransition: boolean;
    currentUserRole: string;
    departments: { id: number; name: string }[];
}>();
</script>

<template>
    <div>
        <Head title="Ticket Detail" />
        <p>Ticket detail page placeholder</p>
    </div>
</template>
