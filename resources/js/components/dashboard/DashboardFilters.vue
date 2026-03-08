<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

import { dashboard } from '@/routes';
import type { DashboardFilters, FilterOption } from '@/types/dashboard';

const props = defineProps<{
    filters: DashboardFilters;
    availableYears: number[];
    barangays: FilterOption[];
}>();

const year = ref(props.filters.year);
const month = ref<number | null>(props.filters.month);
const barangayId = ref<number | null>(props.filters.barangay_id);

const months = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December',
];

function applyFilters(): void {
    const params: Record<string, number> = { year: year.value };

    if (month.value) {
        params.month = month.value;
    }

    if (barangayId.value) {
        params.barangay_id = barangayId.value;
    }

    router.get(dashboard(), params, {
        preserveState: true,
        preserveScroll: true,
    });
}

watch([year, month, barangayId], () => {
    applyFilters();
});
</script>

<template>
    <div
        class="flex flex-wrap items-end gap-3 rounded-xl border bg-white px-4 py-3"
    >
        <div class="flex flex-col gap-1">
            <label
                class="text-xs font-medium whitespace-nowrap text-muted-foreground"
                >Year</label
            >
            <select
                v-model.number="year"
                class="h-8 rounded-md border border-input bg-muted/30 px-3 py-1.5 text-sm outline-none focus:border-cctv-blue2 focus:bg-white"
            >
                <option
                    v-for="y in availableYears"
                    :key="y"
                    :value="y"
                >
                    {{ y }}
                </option>
            </select>
        </div>

        <div class="flex flex-col gap-1">
            <label
                class="text-xs font-medium whitespace-nowrap text-muted-foreground"
                >Month</label
            >
            <select
                v-model="month"
                class="h-8 rounded-md border border-input bg-muted/30 px-3 py-1.5 text-sm outline-none focus:border-cctv-blue2 focus:bg-white"
            >
                <option :value="null">All Months</option>
                <option
                    v-for="(name, index) in months"
                    :key="index"
                    :value="index + 1"
                >
                    {{ name }}
                </option>
            </select>
        </div>

        <div class="flex flex-col gap-1">
            <label
                class="text-xs font-medium whitespace-nowrap text-muted-foreground"
                >Barangay</label
            >
            <select
                v-model="barangayId"
                class="h-8 rounded-md border border-input bg-muted/30 px-3 py-1.5 text-sm outline-none focus:border-cctv-blue2 focus:bg-white"
            >
                <option :value="null">All Barangays</option>
                <option
                    v-for="b in barangays"
                    :key="b.id"
                    :value="b.id"
                >
                    {{ b.name }}
                </option>
            </select>
        </div>
    </div>
</template>
