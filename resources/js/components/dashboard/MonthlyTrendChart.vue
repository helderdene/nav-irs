<script setup lang="ts">
import {
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Legend,
    LinearScale,
    Title,
    Tooltip,
} from 'chart.js';
import { computed } from 'vue';
import { Bar } from 'vue-chartjs';

import type { MonthlyTrendData, TypeCount } from '@/types/dashboard';

ChartJS.register(
    CategoryScale,
    LinearScale,
    BarElement,
    Title,
    Tooltip,
    Legend,
);

const props = defineProps<{
    data: MonthlyTrendData[];
    typeCounts: TypeCount[];
}>();

const chartColorMap: Record<string, string> = {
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

const activeTypes = computed(() =>
    props.typeCounts.filter((t) => t.id !== 0),
);

const chartData = computed(() => ({
    labels: props.data.map((d) => d.month),
    datasets: activeTypes.value.map((type) => ({
        label: type.name,
        data: props.data.map(
            (d) =>
                (d.counts_by_type as Record<number, number>)[type.id] ?? 0,
        ),
        backgroundColor: chartColorMap[type.color] ?? chartColorMap.slate,
        borderRadius: 2,
    })),
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    scales: {
        x: { stacked: true },
        y: {
            stacked: true,
            beginAtZero: true,
            ticks: { stepSize: 1, precision: 0 },
        },
    },
    plugins: {
        legend: { display: true, position: 'top' as const },
    },
};
</script>

<template>
    <div class="flex flex-col rounded-xl border bg-white p-4">
        <h3 class="mb-3 text-sm font-semibold text-foreground">
            Monthly Incident Trend
        </h3>
        <div class="min-h-[250px] flex-1">
            <Bar :data="chartData" :options="chartOptions" />
        </div>
    </div>
</template>
