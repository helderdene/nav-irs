<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import { AlertTriangle, Download } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

import {
    index as ticketsIndex,
    exportMethod,
} from '@/actions/App/Http/Controllers/TicketController';
import DataTable from '@/components/DataTable.vue';
import DataTablePagination from '@/components/DataTablePagination.vue';
import FilterBar from '@/components/FilterBar.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useTableFilters } from '@/composables/useTableFilters';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, FilterConfig, PaginationData } from '@/types';
import type { TicketData } from '@/types/ticket';

interface TicketIndexProps {
    tickets: {
        data: TicketData[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: {
        search?: string;
        status?: string;
        department_id?: string;
        date_from?: string;
        date_to?: string;
        incident_type?: string;
    };
    canSeePhone: boolean;
    enforcerNoDepartment: boolean;
    departments: { id: number; name: string }[];
    statuses: { value: string; label: string }[];
    incidentTypes: { value: string; label: string }[];
}

const props = defineProps<TicketIndexProps>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Tickets', href: ticketsIndex().url },
];

const tableFilters = useTableFilters(ticketsIndex().url, {
    search: props.filters.search ?? null,
    status: props.filters.status ?? null,
    department_id: props.filters.department_id ?? null,
    date_from: props.filters.date_from ?? null,
    date_to: props.filters.date_to ?? null,
    incident_type: props.filters.incident_type ?? null,
});

const filterConfigs: FilterConfig[] = [
    {
        key: 'search',
        type: 'search',
        label: 'Search',
        placeholder: 'Search tracking #...',
    },
    {
        key: 'status',
        type: 'select',
        label: 'Status',
        placeholder: 'All Statuses',
        options: props.statuses.map((s) => ({
            value: s.value,
            label: s.label,
        })),
    },
    {
        key: 'department_id',
        type: 'select',
        label: 'Department',
        placeholder: 'All Departments',
        options: props.departments.map((d) => ({
            value: d.id.toString(),
            label: d.name,
        })),
    },
    { key: 'date_from', type: 'date', label: 'From' },
    { key: 'date_to', type: 'date', label: 'To' },
    {
        key: 'incident_type',
        type: 'select',
        label: 'Incident Type',
        placeholder: 'All Types',
        options: props.incidentTypes.map((t) => ({
            value: t.value,
            label: t.label,
        })),
    },
];

const sorting = ref<SortingState>([]);

function handleSortingChange(newSorting: SortingState): void {
    sorting.value = newSorting;

    const sort = newSorting.length > 0 ? newSorting[0] : null;
    const params: Record<string, string> = {};

    Object.entries(tableFilters.filters).forEach(([k, v]) => {
        if (v) {
            params[k] = v;
        }
    });

    if (sort) {
        params.sort = sort.id;
        params.direction = sort.desc ? 'desc' : 'asc';
    }

    router.get(ticketsIndex().url, params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function formatDate(dateString: string): string {
    const date = new Date(dateString);
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const year = date.getFullYear();
    return `${month}/${day}/${year}`;
}

function handleRowClick(row: TicketData): void {
    router.visit('/tickets/' + row.id);
}

function handleExport(): void {
    const params = new URLSearchParams();
    Object.entries(tableFilters.filters).forEach(([k, v]) => {
        if (v) {
            params.set(k, v);
        }
    });
    const qs = params.toString();
    window.location.href = exportMethod().url + (qs ? '?' + qs : '');
}

const columns: ColumnDef<TicketData, unknown>[] = [
    {
        accessorKey: 'tracking_number',
        header: 'Tracking #',
        enableSorting: true,
        cell: ({ row }) =>
            h(
                'span',
                { class: 'font-mono text-sm font-semibold' },
                row.original.tracking_number,
            ),
        meta: { className: 'w-[130px]' },
    },
    {
        accessorKey: 'status',
        header: 'Status',
        enableSorting: true,
        cell: ({ row }) => h(StatusBadge, { status: row.original.status }),
        meta: { className: 'w-[120px]' },
    },
    {
        accessorKey: 'incident_type_label',
        header: 'Incident Type',
        enableSorting: false,
    },
    {
        id: 'department',
        header: 'Department',
        enableSorting: false,
        cell: ({ row }) => row.original.department?.name ?? '-',
    },
    {
        id: 'reporter_name',
        header: 'Reporter',
        enableSorting: false,
        cell: ({ row }) => row.original.reporter_name ?? '-',
    },
    {
        accessorKey: 'created_at',
        header: 'Created',
        enableSorting: true,
        cell: ({ row }) => formatDate(row.original.created_at),
        meta: { className: 'w-[100px]' },
    },
];

const pagination = computed<PaginationData>(() => ({
    current_page: props.tickets.current_page,
    last_page: props.tickets.last_page,
    per_page: props.tickets.per_page,
    total: props.tickets.total,
    from: props.tickets.from ?? 0,
    to: props.tickets.to ?? 0,
}));

const sortOptions = [
    { id: 'tracking_number', label: 'Tracking #' },
    { id: 'status', label: 'Status' },
    { id: 'created_at', label: 'Created' },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Tickets" />

        <template #actions>
            <Button variant="outline" size="sm" @click="handleExport">
                <Download class="mr-1.5 size-4" />
                Export List
            </Button>
        </template>

        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <!-- Enforcer no-department alert -->
            <div
                v-if="enforcerNoDepartment"
                class="flex flex-col items-center justify-center rounded-xl border border-amber-200 bg-amber-50 px-6 py-10 text-center"
            >
                <div
                    class="mb-3 flex size-12 items-center justify-center rounded-full bg-amber-100"
                >
                    <AlertTriangle class="size-6 text-amber-600" />
                </div>
                <h3 class="text-base font-semibold text-amber-900">
                    No Department Assigned
                </h3>
                <p class="mt-1 max-w-md text-sm text-amber-700">
                    You are not assigned to a department yet. Contact your
                    administrator to get started.
                </p>
            </div>

            <FilterBar
                :filters="filterConfigs"
                :model-value="tableFilters.filters"
                :has-active-filters="tableFilters.hasActiveFilters.value"
                @update:model-value="
                    Object.assign(tableFilters.filters, $event)
                "
                @clear="tableFilters.clearFilters()"
            />

            <DataTable
                :columns="columns"
                :data="props.tickets.data"
                :sorting="sorting"
                :sort-options="sortOptions"
                @update:sorting="handleSortingChange"
                @row-click="handleRowClick"
            >
                <template #card="{ item }">
                    <div
                        class="cursor-pointer rounded-[10px] border bg-white p-4 transition-colors active:bg-muted/50"
                        @click="router.visit('/tickets/' + (item as TicketData).id)"
                    >
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-sm font-semibold">{{
                                (item as TicketData).tracking_number
                            }}</span>
                            <StatusBadge
                                :status="(item as TicketData).status"
                            />
                        </div>
                        <div class="mt-1 text-xs text-muted-foreground">
                            {{
                                formatDate(
                                    (item as TicketData).created_at,
                                )
                            }}
                        </div>
                        <div class="mt-1 text-sm text-muted-foreground">
                            {{ (item as TicketData).incident_type_label }}
                        </div>
                        <div class="text-sm text-muted-foreground">
                            {{
                                (item as TicketData).department?.name ?? '-'
                            }}
                        </div>
                    </div>
                </template>

            </DataTable>

            <DataTablePagination
                :pagination="pagination"
                :base-url="ticketsIndex().url"
                :current-filters="tableFilters.filters"
            />
        </div>
    </AppLayout>
</template>
