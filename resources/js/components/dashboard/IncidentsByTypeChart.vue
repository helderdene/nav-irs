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

import type { ChartDataPoint } from '@/types/dashboard';

ChartJS.register(
    CategoryScale,
    LinearScale,
    BarElement,
    Title,
    Tooltip,
    Legend,
);

const props = defineProps<{
    data: ChartDataPoint[];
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

const chartData = computed(() => ({
    labels: props.data.map((d) => d.label),
    datasets: [
        {
            data: props.data.map((d) => d.count),
            backgroundColor: props.data.map(
                (d) => chartColorMap[d.color] ?? chartColorMap.slate,
            ),
            borderRadius: 4,
        },
    ],
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    indexAxis: 'y' as const,
    plugins: {
        legend: { display: false },
    },
    scales: {
        x: {
            beginAtZero: true,
            ticks: { stepSize: 1, precision: 0 },
        },
    },
};
</script>

<template>
    <div class="flex flex-col rounded-xl border bg-white p-4">
        <h3 class="mb-3 text-sm font-semibold text-foreground">
            Incidents by Type
        </h3>
        <div class="min-h-[250px] flex-1">
            <Bar :data="chartData" :options="chartOptions" />
        </div>
    </div>
</template>
