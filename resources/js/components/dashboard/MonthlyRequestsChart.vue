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

ChartJS.register(
    CategoryScale,
    LinearScale,
    BarElement,
    Title,
    Tooltip,
    Legend,
);

const props = defineProps<{
    data: number[];
}>();

const labels = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'May',
    'Jun',
    'Jul',
    'Aug',
    'Sep',
    'Oct',
    'Nov',
    'Dec',
];

const chartData = computed(() => ({
    labels,
    datasets: [
        {
            label: 'CCTV Requests',
            data: props.data,
            backgroundColor: '#2563eb',
            borderRadius: 4,
        },
    ],
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
    },
    scales: {
        y: {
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
    <div class="flex flex-col rounded-xl border bg-white p-4">
        <h3 class="mb-3 text-sm font-semibold text-foreground">
            Monthly CCTV Requests
        </h3>
        <div class="min-h-[250px] flex-1">
            <Bar :data="chartData" :options="chartOptions" />
        </div>
    </div>
</template>
