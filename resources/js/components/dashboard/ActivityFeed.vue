<script setup lang="ts">
import { useTimeAgo } from '@vueuse/core';

import type { ActivityItem } from '@/types/dashboard';

defineProps<{
    data: ActivityItem[];
}>();

const colorDotMap: Record<string, string> = {
    red: '#ef4444',
    orange: '#f97316',
    amber: '#f59e0b',
    yellow: '#eab308',
    green: '#22c55e',
    emerald: '#10b981',
    sky: '#0ea5e9',
    blue: '#3b82f6',
    purple: '#a855f7',
    rose: '#f43f5e',
    slate: '#64748b',
    gray: '#6b7280',
};

function getTimeAgo(dateStr: string): string {
    return useTimeAgo(new Date(dateStr)).value;
}

function getDotColor(color: string): string {
    return colorDotMap[color] ?? '#6b7280';
}
</script>

<template>
    <div class="rounded-xl border bg-white">
        <div class="border-b px-4 py-3">
            <h3 class="text-sm font-semibold text-gray-900">Recent Activity</h3>
        </div>
        <div class="divide-y">
            <template v-if="data.length === 0">
                <div
                    class="px-4 py-8 text-center text-sm text-muted-foreground"
                >
                    No recent activity
                </div>
            </template>
            <template v-else>
                <div
                    v-for="item in data"
                    :key="item.id"
                    class="flex w-full items-start gap-3 px-4 py-3"
                >
                    <span
                        class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full"
                        :style="{
                            backgroundColor: getDotColor(item.type_color),
                        }"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="text-sm">
                            <span class="font-semibold">{{
                                item.causer_name
                            }}</span>
                            {{ item.event }} a
                            {{ item.type_name }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ getTimeAgo(item.created_at) }}
                        </p>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>
