<script setup lang="ts">
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import {
    FlexRender,
    getCoreRowModel,
    getSortedRowModel,
    useVueTable,
} from '@tanstack/vue-table';
import { router } from '@inertiajs/vue3';
import {
    ChevronDown,
    ChevronUp,
    ChevronsUpDown,
    Inbox,
} from 'lucide-vue-next';
import { h, ref } from 'vue';

import StatusBadge from '@/components/StatusBadge.vue';
import type { UnresolvedTicketRow } from '@/types/dashboard';

const props = defineProps<{
    data: UnresolvedTicketRow[];
}>();

const sorting = ref<SortingState>([{ id: 'age_days', desc: true }]);

const columns: ColumnDef<UnresolvedTicketRow>[] = [
    {
        accessorKey: 'tracking_number',
        header: 'Tracking #',
        enableSorting: false,
        cell: ({ row }) =>
            h(
                'span',
                { class: 'font-mono text-xs font-semibold' },
                row.original.tracking_number,
            ),
    },
    {
        accessorKey: 'status',
        header: 'Status',
        enableSorting: true,
        cell: ({ row }) => h(StatusBadge, { status: row.original.status }),
    },
    {
        accessorKey: 'incident_type_label',
        header: 'Type',
        enableSorting: false,
    },
    {
        id: 'department_name',
        accessorKey: 'department_name',
        header: 'Department',
        enableSorting: false,
        cell: ({ row }) => row.original.department_name ?? '-',
    },
    {
        accessorKey: 'age_days',
        header: 'Age',
        enableSorting: true,
        cell: ({ row }) => {
            const days = row.original.age_days;
            const cls =
                days >= 7
                    ? 'font-semibold text-red-600'
                    : days >= 3
                      ? 'font-medium text-amber-600'
                      : 'text-muted-foreground';
            return h('span', { class: cls }, `${days}d`);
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
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-semibold text-gray-900">
                    Needs Resolution
                </h3>
                <span
                    v-if="data.length > 0"
                    class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700"
                >
                    {{ data.length }}
                </span>
            </div>
        </div>
        <div v-if="data.length === 0" class="flex flex-col items-center py-8">
            <Inbox class="size-8 text-muted-foreground/50" />
            <p class="mt-2 text-sm text-muted-foreground">
                No unresolved tickets
            </p>
        </div>
        <div v-else class="overflow-x-auto">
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
                        class="cursor-pointer border-b last:border-b-0 even:bg-gray-50 hover:bg-muted/50"
                        @click="router.visit('/tickets/' + row.original.id)"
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
