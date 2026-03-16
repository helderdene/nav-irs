<script setup lang="ts">
import type {
    ColumnDef,
    PaginationState,
    SortingState,
} from '@tanstack/vue-table';
import {
    FlexRender,
    getCoreRowModel,
    getPaginationRowModel,
    getSortedRowModel,
    useVueTable,
} from '@tanstack/vue-table';
import {
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ChevronUp,
    ChevronsUpDown,
    Inbox,
} from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

import { router } from '@inertiajs/vue3';

import StatusBadge from '@/components/StatusBadge.vue';
import type { NeedsResolutionRow } from '@/types/dashboard';

const props = defineProps<{
    data: NeedsResolutionRow[];
}>();

const sorting = ref<SortingState>([{ id: 'age_days', desc: true }]);
const pagination = ref<PaginationState>({ pageIndex: 0, pageSize: 10 });

function statusLabel(row: NeedsResolutionRow): string {
    if (row.status === 'no_ticket') return 'No Ticket';
    if (row.status === 'pending_result') return 'Pending Result';
    return row.status;
}

const columns: ColumnDef<NeedsResolutionRow>[] = [
    {
        accessorKey: 'reference',
        header: 'Reference',
        enableSorting: false,
        cell: ({ row }) => {
            const isTicket = row.original.kind === 'ticket';
            return h(
                'span',
                {
                    class: isTicket
                        ? 'font-mono text-xs font-semibold'
                        : 'text-xs font-semibold',
                },
                row.original.reference,
            );
        },
    },
    {
        id: 'kind',
        header: 'Type',
        enableSorting: false,
        cell: ({ row }) => {
            const isTicket = row.original.kind === 'ticket';
            return h(
                'span',
                {
                    class: isTicket
                        ? 'inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700'
                        : 'inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600',
                },
                isTicket ? 'Ticket' : 'Incident',
            );
        },
    },
    {
        accessorKey: 'status',
        header: 'Status',
        enableSorting: true,
        cell: ({ row }) => {
            const status = row.original.status;
            if (status === 'no_ticket') {
                return h(
                    'span',
                    {
                        class: 'inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-semibold text-rose-700',
                    },
                    'No Ticket',
                );
            }
            if (status === 'pending_result') {
                return h(
                    'span',
                    {
                        class: 'inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700',
                    },
                    'Pending Result',
                );
            }
            return h(StatusBadge, { status });
        },
    },
    {
        accessorKey: 'incident_type_label',
        header: 'Incident',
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
    getPaginationRowModel: getPaginationRowModel(),
    state: {
        get sorting() {
            return sorting.value;
        },
        get pagination() {
            return pagination.value;
        },
    },
    onSortingChange: (updater) => {
        sorting.value =
            typeof updater === 'function' ? updater(sorting.value) : updater;
    },
    onPaginationChange: (updater) => {
        pagination.value =
            typeof updater === 'function'
                ? updater(pagination.value)
                : updater;
    },
});

const pageInfo = computed(() => {
    const page = pagination.value.pageIndex + 1;
    const total = table.getPageCount();
    return `${page} of ${total}`;
});

function getSortIcon(columnId: string) {
    const sort = sorting.value.find((s) => s.id === columnId);
    if (!sort) return ChevronsUpDown;
    return sort.desc ? ChevronDown : ChevronUp;
}

function handleRowClick(row: NeedsResolutionRow): void {
    if (row.url) {
        router.visit(row.url);
    }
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
                All incidents and tickets are resolved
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
                        :class="[
                            'border-b last:border-b-0 even:bg-gray-50',
                            row.original.url
                                ? 'cursor-pointer hover:bg-muted/50'
                                : '',
                        ]"
                        @click="handleRowClick(row.original)"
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
            <div
                v-if="table.getPageCount() > 1"
                class="flex items-center justify-between border-t px-4 py-2"
            >
                <span class="text-xs text-muted-foreground">
                    Page {{ pageInfo }}
                </span>
                <div class="flex items-center gap-1">
                    <button
                        class="inline-flex size-7 items-center justify-center rounded-md border text-muted-foreground transition-colors hover:bg-muted disabled:opacity-50"
                        :disabled="!table.getCanPreviousPage()"
                        @click="table.previousPage()"
                    >
                        <ChevronLeft class="size-4" />
                    </button>
                    <button
                        class="inline-flex size-7 items-center justify-center rounded-md border text-muted-foreground transition-colors hover:bg-muted disabled:opacity-50"
                        :disabled="!table.getCanNextPage()"
                        @click="table.nextPage()"
                    >
                        <ChevronRight class="size-4" />
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
