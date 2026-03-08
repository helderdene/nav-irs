<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { useTimeAgo } from '@vueuse/core';
import { computed } from 'vue';

import { index as cctvRequestsIndex } from '@/routes/cctv-requests';
import { index as violationsIndex } from '@/routes/violations';
import { index as accidentsIndex } from '@/routes/accidents';
import { index as apprehensionsIndex } from '@/routes/apprehensions';
import { index as wasteDisposalsIndex } from '@/routes/waste-disposals';
import { index as electricalIncidentsIndex } from '@/routes/electrical-incidents';
import type { ActivityItem } from '@/types/dashboard';

const props = defineProps<{
    data: ActivityItem[];
}>();

const moduleColors: Record<string, string> = {
    cctv_request: '#22c55e',
    violation: '#ea580c',
    apprehension: '#2563eb',
    accident: '#dc2626',
    waste_disposal: '#eab308',
    electrical_incident: '#8b5cf6',
};

const moduleLabels: Record<string, string> = {
    cctv_request: 'CCTV Request',
    violation: 'Violation',
    apprehension: 'Apprehension',
    accident: 'Accident',
    waste_disposal: 'Waste Disposal',
    electrical_incident: 'Electrical Incident',
};

const moduleRoutes: Record<string, () => string> = {
    cctv_request: () => cctvRequestsIndex.url(),
    violation: () => violationsIndex.url(),
    accident: () => accidentsIndex.url(),
    apprehension: () => apprehensionsIndex.url(),
    waste_disposal: () => wasteDisposalsIndex.url(),
    electrical_incident: () => electricalIncidentsIndex.url(),
};

function navigateToModule(module: string): void {
    const routeFn = moduleRoutes[module];
    if (routeFn) {
        router.visit(routeFn());
    }
}

function getTimeAgo(dateStr: string): string {
    return useTimeAgo(new Date(dateStr)).value;
}

function getDotColor(module: string): string {
    return moduleColors[module] ?? '#6b7280';
}

function getModuleLabel(module: string): string {
    return moduleLabels[module] ?? module;
}
</script>

<template>
    <div class="rounded-xl border bg-white">
        <div class="border-b px-4 py-3">
            <h3 class="text-sm font-semibold text-gray-900">
                Recent Activity
            </h3>
        </div>
        <div class="divide-y">
            <template v-if="data.length === 0">
                <div class="px-4 py-8 text-center text-sm text-muted-foreground">
                    No recent activity
                </div>
            </template>
            <template v-else>
                <button
                    v-for="item in data"
                    :key="item.id"
                    class="flex w-full cursor-pointer items-start gap-3 px-4 py-3 text-left transition-colors hover:bg-gray-50"
                    @click="navigateToModule(item.module)"
                >
                    <span
                        class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full"
                        :style="{ backgroundColor: getDotColor(item.module) }"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="text-sm">
                            <span class="font-semibold">{{
                                item.causer_name
                            }}</span>
                            {{ item.event }} a
                            {{ getModuleLabel(item.module) }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ getTimeAgo(item.created_at) }}
                        </p>
                    </div>
                </button>
            </template>
        </div>
    </div>
</template>
