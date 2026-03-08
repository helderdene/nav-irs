<script setup lang="ts">
import {
    AlertTriangle,
    BarChart3,
    Car,
    Shield,
    Trash2,
    Video,
    Zap,
} from 'lucide-vue-next';
import { computed, type Component } from 'vue';

import type { ModuleCount, ModuleCounts } from '@/types/dashboard';

const props = defineProps<{
    moduleCounts: ModuleCounts;
}>();

interface CardConfig {
    key: keyof ModuleCounts;
    label: string;
    icon: Component;
    bgColor: string;
    iconColor: string;
}

const cards: CardConfig[] = [
    {
        key: 'cctvRequests',
        label: 'CCTV Requests',
        icon: Video,
        bgColor: 'bg-blue-100',
        iconColor: 'text-blue-600',
    },
    {
        key: 'violations',
        label: 'Violations',
        icon: AlertTriangle,
        bgColor: 'bg-amber-100',
        iconColor: 'text-amber-600',
    },
    {
        key: 'apprehensions',
        label: 'Apprehensions',
        icon: Shield,
        bgColor: 'bg-indigo-100',
        iconColor: 'text-indigo-600',
    },
    {
        key: 'accidents',
        label: 'Accidents',
        icon: Car,
        bgColor: 'bg-red-100',
        iconColor: 'text-red-600',
    },
    {
        key: 'wasteDisposals',
        label: 'Waste Disposals',
        icon: Trash2,
        bgColor: 'bg-green-100',
        iconColor: 'text-green-600',
    },
    {
        key: 'electricalIncidents',
        label: 'Electrical Incidents',
        icon: Zap,
        bgColor: 'bg-orange-100',
        iconColor: 'text-orange-600',
    },
    {
        key: 'total',
        label: 'Total',
        icon: BarChart3,
        bgColor: 'bg-slate-100',
        iconColor: 'text-slate-600',
    },
];

const cardData = computed(() =>
    cards.map((card) => ({
        ...card,
        module: props.moduleCounts[card.key] as ModuleCount,
    })),
);

function trendText(trend: number): string {
    if (trend > 0) return `${trend} vs last month`;
    if (trend < 0) return `${Math.abs(trend)} vs last month`;
    return 'No change';
}
</script>

<template>
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <div
            v-for="card in cardData"
            :key="card.key"
            class="rounded-xl border bg-white p-4 shadow-sm"
        >
            <div class="flex items-center gap-3">
                <div
                    class="flex size-10 items-center justify-center rounded-full"
                    :class="card.bgColor"
                >
                    <component
                        :is="card.icon"
                        class="size-5"
                        :class="card.iconColor"
                    />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-3xl font-bold text-foreground">
                        {{ card.module.count }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{ card.label }}
                    </p>
                </div>
            </div>
            <div class="mt-3 text-xs">
                <span
                    v-if="card.module.trend > 0"
                    class="font-medium text-green-600"
                >
                    &uarr; {{ trendText(card.module.trend) }}
                </span>
                <span
                    v-else-if="card.module.trend < 0"
                    class="font-medium text-red-600"
                >
                    &darr; {{ trendText(card.module.trend) }}
                </span>
                <span v-else class="text-muted-foreground">
                    &mdash; {{ trendText(card.module.trend) }}
                </span>
            </div>
        </div>
    </div>
</template>
