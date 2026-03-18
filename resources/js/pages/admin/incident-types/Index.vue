<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

import AppSidebarLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { AdminIncidentCategory } from '@/types/admin';

defineProps<{
    categories: AdminIncidentCategory[];
    roles: string[];
}>();
</script>

<template>
    <AppSidebarLayout>
        <Head title="Incident Types" />
        <div class="p-6">
            <h1 class="text-2xl font-bold">Incident Types</h1>
            <p class="text-muted-foreground mt-1">Manage categories and incident types. (Placeholder - Plan 03)</p>
        </div>
    </AppSidebarLayout>
</template>
