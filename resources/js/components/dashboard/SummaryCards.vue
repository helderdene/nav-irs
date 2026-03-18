<script setup lang="ts">
import { BarChart3 } from 'lucide-vue-next';

import DynamicIcon from '@/components/DynamicIcon.vue';
import type { TypeCount } from '@/types/dashboard';

defineProps<{
    typeCounts: TypeCount[];
}>();

const summaryCardColorClasses: Record<string, { bg: string; icon: string }> = {
    red: { bg: 'bg-red-100', icon: 'text-red-600' },
    orange: { bg: 'bg-orange-100', icon: 'text-orange-600' },
    amber: { bg: 'bg-amber-100', icon: 'text-amber-600' },
    yellow: { bg: 'bg-yellow-100', icon: 'text-yellow-600' },
    green: { bg: 'bg-green-100', icon: 'text-green-600' },
    emerald: { bg: 'bg-emerald-100', icon: 'text-emerald-600' },
    sky: { bg: 'bg-sky-100', icon: 'text-sky-600' },
    blue: { bg: 'bg-blue-100', icon: 'text-blue-600' },
    purple: { bg: 'bg-purple-100', icon: 'text-purple-600' },
    rose: { bg: 'bg-rose-100', icon: 'text-rose-600' },
    slate: { bg: 'bg-slate-100', icon: 'text-slate-600' },
    gray: { bg: 'bg-gray-100', icon: 'text-gray-600' },
};

function getColorClasses(color: string): { bg: string; icon: string } {
    return summaryCardColorClasses[color] ?? summaryCardColorClasses.slate;
}

function trendText(trend: number): string {
    if (trend > 0) return `${trend} vs last month`;
    if (trend < 0) return `${Math.abs(trend)} vs last month`;
    return 'No change';
}
</script>

<template>
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <div
            v-for="type in typeCounts"
            :key="type.id"
            class="rounded-xl border bg-white p-4 shadow-sm"
        >
            <div class="flex items-center gap-3">
                <div
                    class="flex size-10 items-center justify-center rounded-full"
                    :class="getColorClasses(type.color).bg"
                >
                    <BarChart3
                        v-if="type.id === 0"
                        class="size-5"
                        :class="getColorClasses(type.color).icon"
                    />
                    <DynamicIcon
                        v-else
                        :name="type.icon"
                        :size="20"
                        :class="getColorClasses(type.color).icon"
                    />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-3xl font-semibold text-foreground">
                        {{ type.count }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{ type.name }}
                    </p>
                </div>
            </div>
            <div class="mt-3 text-xs">
                <span
                    v-if="type.trend > 0"
                    class="font-medium text-green-600"
                >
                    &uarr; {{ trendText(type.trend) }}
                </span>
                <span
                    v-else-if="type.trend < 0"
                    class="font-medium text-red-600"
                >
                    &darr; {{ trendText(type.trend) }}
                </span>
                <span v-else class="text-muted-foreground">
                    &mdash; {{ trendText(type.trend) }}
                </span>
            </div>
        </div>
    </div>
</template>
