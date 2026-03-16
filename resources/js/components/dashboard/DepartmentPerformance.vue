<script setup lang="ts">
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import {
    FlexRender,
    getCoreRowModel,
    getSortedRowModel,
    useVueTable,
} from '@tanstack/vue-table';
import { ChevronDown, ChevronUp, ChevronsUpDown } from 'lucide-vue-next';
import { ref } from 'vue';

import type { DepartmentPerformanceRow } from '@/types/ticket';

const props = defineProps<{
    data: DepartmentPerformanceRow[];
}>();

const sorting = ref<SortingState>([{ id: 'assigned_count', desc: true }]);

const columns: ColumnDef<DepartmentPerformanceRow>[] = [
    {
        accessorKey: 'name',
        header: 'Department',
        enableSorting: true,
    },
    {
        accessorKey: 'assigned_count',
        header: 'Assigned',
        enableSorting: true,
    },
    {
        accessorKey: 'resolved_count',
        header: 'Resolved',
        enableSorting: true,
    },
    {
        accessorKey: 'avg_resolution_hours',
        header: 'Avg Resolution',
        enableSorting: true,
        cell: ({ row }) =>
            row.original.avg_resolution_hours !== null
                ? `${row.original.avg_resolution_hours}h`
                : '--',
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
                Department Performance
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
