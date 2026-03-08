<script setup lang="ts">
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import {
    FlexRender,
    getCoreRowModel,
    getSortedRowModel,
    useVueTable,
} from '@tanstack/vue-table';
import { ChevronDown, ChevronUp, ChevronsUpDown } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

import type { BarangayRow } from '@/types/dashboard';

const props = defineProps<{
    data: BarangayRow[];
}>();

const sorting = ref<SortingState>([{ id: 'total', desc: true }]);

const maxTotal = computed(() => {
    if (props.data.length === 0) return 1;
    return Math.max(...props.data.map((row) => row.total), 1);
});

const columns: ColumnDef<BarangayRow>[] = [
    {
        accessorKey: 'name',
        header: 'Barangay',
        enableSorting: true,
    },
    {
        accessorKey: 'cctv_requests_count',
        header: 'Requests',
        enableSorting: true,
    },
    {
        accessorKey: 'violations_count',
        header: 'Violations',
        enableSorting: true,
    },
    {
        accessorKey: 'apprehensions_count',
        header: 'Appreh.',
        enableSorting: true,
    },
    {
        accessorKey: 'accidents_count',
        header: 'Accidents',
        enableSorting: true,
    },
    {
        accessorKey: 'waste_disposals_count',
        header: 'Waste',
        enableSorting: true,
    },
    {
        accessorKey: 'electrical_incidents_count',
        header: 'Electrical',
        enableSorting: true,
    },
    {
        accessorKey: 'total',
        header: 'Total',
        enableSorting: true,
        cell: ({ row }) => {
            const total = row.getValue<number>('total');
            const width = `${(total / maxTotal.value) * 100}%`;
            return h('div', { class: 'flex items-center gap-2' }, [
                h('span', { class: 'w-8 text-right font-medium' }, total),
                h('div', { class: 'h-1.5 flex-1 rounded-full bg-gray-100' }, [
                    h('div', {
                        class: 'h-1.5 rounded-full bg-blue-500 transition-all',
                        style: { width },
                    }),
                ]),
            ]);
        },
    },
];

const table = useVueTable({
    get data() {
        return props.data;
    },
    columns,
    getCoreRowModel: getCoreRowModel(),
    getSortedRowModel: getSortedRowModel(),
    state: {
        get sorting() {
            return sorting.value;
        },
    },
    onSortingChange: (updater) => {
        sorting.value =
            typeof updater === 'function' ? updater(sorting.value) : updater;
    },
});

function getSortIcon(columnId: string) {
    const sort = sorting.value.find((s) => s.id === columnId);
    if (!sort) return ChevronsUpDown;
    return sort.desc ? ChevronDown : ChevronUp;
}
</script>

<template>
    <div class="rounded-xl border bg-white">
        <div class="border-b px-4 py-3">
            <h3 class="text-sm font-semibold text-gray-900">
                Incidents by Barangay
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr
                        v-for="headerGroup in table.getHeaderGroups()"
                        :key="headerGroup.id"
                        class="bg-gray-50"
                    >
                        <th
                            v-for="header in headerGroup.headers"
                            :key="header.id"
                            class="px-3 py-2 text-left text-xs font-semibold text-gray-500"
                        >
                            <button
                                v-if="header.column.getCanSort()"
                                class="flex cursor-pointer items-center gap-1"
                                @click="
                                    header.column.getToggleSortingHandler()?.(
                                        $event,
                                    )
                                "
                            >
                                <FlexRender
                                    :render="header.column.columnDef.header"
                                    :props="header.getContext()"
                                />
                                <component
                                    :is="getSortIcon(header.column.id)"
                                    class="size-3 shrink-0 opacity-50"
                                />
                            </button>
                            <template v-else>
                                <FlexRender
                                    :render="header.column.columnDef.header"
                                    :props="header.getContext()"
                                />
                            </template>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in table.getRowModel().rows"
                        :key="row.id"
                        class="border-b last:border-b-0 even:bg-gray-50"
                    >
                        <td
                            v-for="cell in row.getVisibleCells()"
                            :key="cell.id"
                            class="px-3 py-2"
                        >
                            <FlexRender
                                :render="cell.column.columnDef.cell"
                                :props="cell.getContext()"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
