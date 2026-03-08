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

const chartData = computed(() => ({
    labels: props.data.map((d) => d.label),
    datasets: [
        {
            label: 'Cases',
            data: props.data.map((d) => d.count),
            backgroundColor: '#1e3a5f',
            borderRadius: 4,
        },
    ],
}));

const chartOptions = {
    indexAxis: 'y' as const,
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
    },
    scales: {
        x: {
            beginAtZero: true,
            ticks: {
                stepSize: 1,
                precision: 0,
            },
        },
    },
};
</script>

<template>
    <div class="rounded-xl border bg-white p-4">
        <h3 class="mb-3 text-sm font-semibold text-foreground">
            Top 10 Case Types
        </h3>
        <div class="h-[250px]">
            <Bar :data="chartData" :options="chartOptions" />
        </div>
    </div>
</template>
