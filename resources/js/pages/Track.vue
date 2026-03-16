<script setup lang="ts">
defineProps<{
    ticket?: {
        tracking_number: string;
        status: string;
        incident_type_label: string;
        created_at: string;
        updated_at: string;
    };
}>();
</script>

<template>
    <div>
        <h1>Track Your Report</h1>
    </div>
</template>
