<script setup lang="ts" generic="TData, TValue">
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import { FlexRender, getCoreRowModel, useVueTable } from '@tanstack/vue-table';
import { ChevronDown, ChevronUp, ChevronsUpDown, Inbox } from 'lucide-vue-next';
import { computed } from 'vue';

import { Skeleton } from '@/components/ui/skeleton';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

interface SortOption {
    id: string;
    label: string;
}

const props = withDefaults(
    defineProps<{
        columns: ColumnDef<TData, TValue>[];
        data: TData[];
        sorting?: SortingState;
        loading?: boolean;
        sortOptions?: SortOption[];
    }>(),
    {
        sorting: () => [],
        loading: false,
        sortOptions: () => [],
    },
);

const emit = defineEmits<{
    'update:sorting': [SortingState];
    'row-click': [TData];
}>();

const table = useVueTable({
    get data() {
        return props.data;
    },
    get columns() {
        return props.columns;
    },
    getCoreRowModel: getCoreRowModel(),
    manualSorting: true,
    manualPagination: true,
    manualFiltering: true,
    state: {
        get sorting() {
            return props.sorting ?? [];
        },
    },
    onSortingChange: (updater) => {
        const newSorting =
            typeof updater === 'function'
                ? updater(props.sorting ?? [])
                : updater;
        emit('update:sorting', newSorting);
    },
});

function getSortIcon(columnId: string) {
    const sort = props.sorting?.find((s) => s.id === columnId);
    if (!sort) {
        return ChevronsUpDown;
    }
    return sort.desc ? ChevronDown : ChevronUp;
}

const SKELETON_ROWS = 5;

const currentSortValue = computed(() => {
    const sorting = props.sorting;
    if (sorting && sorting.length > 0) {
        return `${sorting[0].id}-${sorting[0].desc ? 'desc' : 'asc'}`;
    }
    return '';
});

function onSortSelectChange(event: Event) {
    const value = (event.target as HTMLSelectElement).value;
    if (!value) {
        emit('update:sorting', []);
        return;
    }
    const lastDash = value.lastIndexOf('-');
    const id = value.substring(0, lastDash);
    const desc = value.substring(lastDash + 1) === 'desc';
    emit('update:sorting', [{ id, desc }]);
}
</script>

<template>
    <!-- Sort dropdown (mobile only, when card slot is provided) -->
    <div
        v-if="$slots.card && sortOptions.length > 0"
        class="flex items-center gap-2 md:hidden"
    >
        <span class="text-xs text-muted-foreground">Sort by:</span>
        <select
            :value="currentSortValue"
            class="h-[30px] rounded-[7px] border border-input bg-muted/30 px-2 text-[13px] outline-none focus:border-cctv-blue2 focus:bg-white"
            @change="onSortSelectChange"
        >
            <option value="">Default</option>
            <template v-for="opt in sortOptions" :key="opt.id">
                <option :value="`${opt.id}-asc`">
                    {{ opt.label }} (A-Z)
                </option>
                <option :value="`${opt.id}-desc`">
                    {{ opt.label }} (Z-A)
                </option>
            </template>
        </select>
    </div>

    <!-- Desktop table view (hidden on mobile when card slot is provided) -->
    <div
        class="w-full overflow-hidden rounded-[10px] border bg-white"
        :class="[$slots.card ? 'hidden md:block' : '']"
    >
        <Table>
            <TableHeader>
                <TableRow
                    v-for="headerGroup in table.getHeaderGroups()"
                    :key="headerGroup.id"
                    class="bg-muted/30 hover:bg-muted/30"
                >
                    <TableHead
                        v-for="header in headerGroup.headers"
                        :key="header.id"
                        class="h-10 px-3 text-[11px] font-semibold tracking-[0.07em] text-muted-foreground uppercase"
                    >
                        <template v-if="!header.isPlaceholder">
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
                                    class="size-3.5 shrink-0 opacity-50"
                                />
                            </button>
                            <template v-else>
                                <FlexRender
                                    :render="header.column.columnDef.header"
                                    :props="header.getContext()"
                                />
                            </template>
                        </template>
                    </TableHead>
                </TableRow>
            </TableHeader>

            <TableBody>
                <!-- Loading state -->
                <template v-if="loading">
                    <TableRow
                        v-for="row in SKELETON_ROWS"
                        :key="`skeleton-${row}`"
                    >
                        <TableCell
                            v-for="col in columns.length"
                            :key="`skeleton-${row}-${col}`"
                            class="px-3 text-[13px]"
                        >
                            <Skeleton class="h-4 w-full" />
                        </TableCell>
                    </TableRow>
                </template>

                <!-- Empty state -->
                <template v-else-if="table.getRowModel().rows.length === 0">
                    <TableRow>
                        <TableCell
                            :colspan="columns.length"
                            class="h-32 text-center"
                        >
                            <div class="flex flex-col items-center gap-2">
                                <Inbox
                                    class="size-8 text-muted-foreground opacity-50"
                                />
                                <span class="text-sm text-muted-foreground"
                                    >No records found</span
                                >
                            </div>
                        </TableCell>
                    </TableRow>
                </template>

                <!-- Data rows -->
                <template v-else>
                    <TableRow
                        v-for="row in table.getRowModel().rows"
                        :id="(row.original as Record<string, unknown>)?.id ? `row-${(row.original as Record<string, unknown>).id}` : undefined"
                        :key="row.id"
                        :class="['transition-colors hover:bg-muted/50', $attrs.onRowClick ? 'cursor-pointer' : '']"
                        @click="emit('row-click', row.original)"
                    >
                        <TableCell
                            v-for="cell in row.getVisibleCells()"
                            :key="cell.id"
                            class="px-3 align-middle text-[13px]"
                        >
                            <FlexRender
                                :render="cell.column.columnDef.cell"
                                :props="cell.getContext()"
                            />
                        </TableCell>
                    </TableRow>
                </template>
            </TableBody>
        </Table>
    </div>

    <!-- Mobile card list (only when card slot is provided) -->
    <div v-if="$slots.card" class="flex flex-col gap-3 md:hidden">
        <!-- Loading skeleton state -->
        <template v-if="loading">
            <div
                v-for="row in SKELETON_ROWS"
                :key="`card-skeleton-${row}`"
                class="rounded-[10px] border bg-white p-4"
            >
                <Skeleton class="mb-2 h-4 w-2/3" />
                <Skeleton class="mb-2 h-3 w-1/2" />
                <Skeleton class="h-3 w-1/3" />
            </div>
        </template>

        <!-- Empty state -->
        <template v-else-if="data.length === 0">
            <div class="flex flex-col items-center gap-2 py-12">
                <Inbox class="size-8 text-muted-foreground opacity-50" />
                <span class="text-sm text-muted-foreground"
                    >No records found</span
                >
            </div>
        </template>

        <!-- Card list -->
        <template v-else>
            <div
                v-for="(item, index) in data"
                :key="(item as Record<string, unknown>).id as string ?? index"
                :id="(item as Record<string, unknown>).id ? `row-${(item as Record<string, unknown>).id}` : undefined"
            >
                <slot name="card" :item="item" />
            </div>
        </template>
    </div>
</template>
