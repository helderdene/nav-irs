<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';

defineProps<{ moduleName: string }>();
</script>

<template>
    <AppLayout>
        <Head :title="moduleName" />
        <div class="flex h-full items-center justify-center p-8">
            <div class="text-center">
                <h2 class="text-lg font-semibold text-muted-foreground">
                    {{ moduleName }}
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">Coming Soon</p>
            </div>
        </div>
    </AppLayout>
</template>
