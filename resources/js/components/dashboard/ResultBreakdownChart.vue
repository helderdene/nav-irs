<script setup lang="ts">
import { ArcElement, Chart as ChartJS, Legend, Tooltip } from 'chart.js';
import type { Plugin } from 'chart.js';
import { computed } from 'vue';
import { Doughnut } from 'vue-chartjs';

ChartJS.register(ArcElement, Tooltip, Legend);

const props = defineProps<{
    positive: number;
    negative: number;
    pending: number;
}>();

const total = computed(() => props.positive + props.negative + props.pending);
const positivePercent = computed(() =>
    total.value > 0 ? Math.round((props.positive / total.value) * 100) : 0,
);

const chartData = computed(() => ({
    labels: ['Positive', 'Negative', 'Pending'],
    datasets: [
        {
            data: [props.positive, props.negative, props.pending],
            backgroundColor: ['#2563eb', '#dc2626', '#ea580c'],
            borderWidth: 0,
        },
    ],
}));

const centerTextPlugin: Plugin<'doughnut'> = {
    id: 'centerText',
    afterDraw(chart) {
        const { ctx } = chart;
        const meta = chart.getDatasetMeta(0);
        if (!meta.controller || !('innerRadius' in meta.controller)) return;

        const controller = meta.controller as unknown as { innerRadius: number; outerRadius: number };
        const { x, y } = (meta.data[0] as unknown as { x: number; y: number });
        ctx.save();

        const percentText = `${positivePercent.value}%`;
        ctx.font = 'bold 20px sans-serif';
        ctx.fillStyle = '#1e293b';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(percentText, x, y - 8);

        ctx.font = '11px sans-serif';
        ctx.fillStyle = '#64748b';
        ctx.fillText('POSITIVE', x, y + 12);

        ctx.restore();
    },
};

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    cutout: '65%',
    plugins: {
        legend: {
            position: 'right' as const,
            labels: {
                usePointStyle: true,
                padding: 12,
            },
        },
    },
};
</script>

<template>
    <div class="rounded-xl border bg-white p-4">
        <h3 class="mb-3 text-sm font-semibold text-foreground">
            Result Breakdown
        </h3>
        <div class="h-[200px]">
            <Doughnut
                :data="chartData"
                :options="chartOptions"
                :plugins="[centerTextPlugin]"
            />
        </div>
    </div>
</template>
