<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight } from 'lucide-vue-next';
import { computed, ref } from 'vue';

import { index as auditLogIndex } from '@/actions/App/Http/Controllers/Admin/AuditLogController';
import DataTablePagination from '@/components/DataTablePagination.vue';
import FilterBar from '@/components/FilterBar.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useTableFilters } from '@/composables/useTableFilters';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, FilterConfig, PaginationData } from '@/types';
import type { AuditLogEntry } from '@/types/admin';

interface AuditLogPageProps {
    activities: {
        data: AuditLogEntry[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: {
        causer_id?: string;
        event?: string;
        date_from?: string;
        date_to?: string;
    };
    users: { id: number; name: string }[];
}

const props = defineProps<AuditLogPageProps>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Audit Log', href: auditLogIndex().url },
];

const tableFilters = useTableFilters(auditLogIndex().url, {
    causer_id: props.filters.causer_id ?? null,
    event: props.filters.event ?? null,
    date_from: props.filters.date_from ?? null,
    date_to: props.filters.date_to ?? null,
});

const filterConfigs = computed<FilterConfig[]>(() => [
    {
        key: 'causer_id',
        type: 'select',
        label: 'User',
        placeholder: 'All Users',
        options: props.users.map((u) => ({
            value: u.id.toString(),
            label: u.name,
        })),
    },
    {
        key: 'event',
        type: 'select',
        label: 'Action',
        placeholder: 'All Actions',
        options: [
            { value: 'created', label: 'Created' },
            { value: 'updated', label: 'Updated' },
            { value: 'deleted', label: 'Deleted' },
        ],
    },
    { key: 'date_from', type: 'date', label: 'From' },
    { key: 'date_to', type: 'date', label: 'To' },
]);

const pagination = computed<PaginationData>(() => ({
    current_page: props.activities.current_page,
    last_page: props.activities.last_page,
    per_page: props.activities.per_page,
    total: props.activities.total,
    from: props.activities.from ?? 0,
    to: props.activities.to ?? 0,
}));

const expandedRows = ref<Set<number>>(new Set());

function toggleRow(id: number): void {
    if (expandedRows.value.has(id)) {
        expandedRows.value.delete(id);
    } else {
        expandedRows.value.add(id);
    }
}

function formatTimestamp(isoString: string): string {
    const date = new Date(isoString);
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const year = date.getFullYear();
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${month}/${day}/${year} ${hours}:${minutes}`;
}

const eventBadgeMap: Record<string, string> = {
    created: 'open',
    updated: 'for_approval',
    deleted: 'negative',
};

const moduleRouteMap: Record<string, string> = {
    cctv_request: '/cctv-requests',
    violation: '/violations',
    apprehension: '/apprehensions',
    accident: '/accidents',
    waste_disposal: '/waste-disposals',
    electrical_incident: '/electrical-incidents',
    user: '/admin/users',
    operator: '/admin/operators',
    barangay: '/admin/barangays',
};

function getModuleLink(logName: string): string | null {
    return moduleRouteMap[logName] ?? null;
}

function formatFieldName(key: string): string {
    return key
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (l) => l.toUpperCase());
}

function formatFieldValue(value: unknown): string {
    if (value === null || value === undefined) {
        return '-';
    }
    if (typeof value === 'boolean') {
        return value ? 'Yes' : 'No';
    }
    return String(value);
}

function getChangedFields(entry: AuditLogEntry): string[] {
    if (entry.event === 'updated' && entry.properties.old && entry.properties.attributes) {
        const oldKeys = Object.keys(entry.properties.old);
        const newKeys = Object.keys(entry.properties.attributes);
        return [...new Set([...oldKeys, ...newKeys])];
    }
    if (entry.properties.attributes) {
        return Object.keys(entry.properties.attributes);
    }
    return [];
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Audit Log" />

        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <FilterBar
                :filters="filterConfigs"
                :model-value="tableFilters.filters"
                :has-active-filters="tableFilters.hasActiveFilters.value"
                @update:model-value="
                    Object.assign(tableFilters.filters, $event)
                "
                @clear="tableFilters.clearFilters()"
            />

            <div class="w-full overflow-hidden rounded-[10px] border bg-white">
                <Table>
                    <TableHeader>
                        <TableRow class="bg-muted/30 hover:bg-muted/30">
                            <TableHead class="h-10 w-10 px-3 text-[11px] font-semibold tracking-[0.07em] text-muted-foreground uppercase" />
                            <TableHead class="h-10 px-3 text-[11px] font-semibold tracking-[0.07em] text-muted-foreground uppercase">
                                User
                            </TableHead>
                            <TableHead class="h-10 px-3 text-[11px] font-semibold tracking-[0.07em] text-muted-foreground uppercase">
                                Action
                            </TableHead>
                            <TableHead class="h-10 px-3 text-[11px] font-semibold tracking-[0.07em] text-muted-foreground uppercase">
                                Model
                            </TableHead>
                            <TableHead class="h-10 px-3 text-[11px] font-semibold tracking-[0.07em] text-muted-foreground uppercase">
                                Description
                            </TableHead>
                            <TableHead class="h-10 px-3 text-[11px] font-semibold tracking-[0.07em] text-muted-foreground uppercase">
                                Timestamp
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <template v-if="props.activities.data.length === 0">
                            <TableRow>
                                <TableCell
                                    :colspan="6"
                                    class="h-32 text-center"
                                >
                                    <div class="flex flex-col items-center gap-2">
                                        <span class="text-sm text-muted-foreground">
                                            No audit log entries found
                                        </span>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </template>
                        <template v-else>
                            <template
                                v-for="entry in props.activities.data"
                                :key="entry.id"
                            >
                                <TableRow
                                    class="cursor-pointer transition-colors hover:bg-muted/50"
                                    @click="toggleRow(entry.id)"
                                >
                                    <TableCell class="w-10 px-3 text-[13px]">
                                        <component
                                            :is="expandedRows.has(entry.id) ? ChevronDown : ChevronRight"
                                            class="size-4 text-muted-foreground"
                                        />
                                    </TableCell>
                                    <TableCell class="px-3 text-[13px]">
                                        {{ entry.causer_name }}
                                    </TableCell>
                                    <TableCell class="px-3 text-[13px]">
                                        <StatusBadge
                                            :status="eventBadgeMap[entry.event] ?? 'closed'"
                                            :label="entry.event"
                                        />
                                    </TableCell>
                                    <TableCell class="px-3 text-[13px]">
                                        {{ entry.subject_type }}
                                    </TableCell>
                                    <TableCell class="px-3 text-[13px]">
                                        {{ entry.description }}
                                    </TableCell>
                                    <TableCell class="px-3 text-[13px]">
                                        {{ formatTimestamp(entry.created_at) }}
                                    </TableCell>
                                </TableRow>

                                <!-- Expanded detail row -->
                                <TableRow
                                    v-show="expandedRows.has(entry.id)"
                                    class="bg-muted/20"
                                >
                                    <TableCell />
                                    <TableCell
                                        :colspan="5"
                                        class="px-3 py-4"
                                    >
                                        <div class="space-y-3">
                                            <div
                                                v-if="entry.properties.ip"
                                                class="text-xs text-muted-foreground"
                                            >
                                                IP Address: {{ entry.properties.ip }}
                                            </div>

                                            <!-- Created event -->
                                            <div
                                                v-if="entry.event === 'created' && entry.properties.attributes"
                                                class="space-y-2"
                                            >
                                                <p class="text-xs font-semibold text-muted-foreground uppercase">
                                                    Created Values
                                                </p>
                                                <div class="grid grid-cols-2 gap-x-6 gap-y-1 text-sm sm:grid-cols-3">
                                                    <div
                                                        v-for="key in getChangedFields(entry)"
                                                        :key="key"
                                                    >
                                                        <span class="text-xs text-muted-foreground">
                                                            {{ formatFieldName(key) }}
                                                        </span>
                                                        <p class="font-medium">
                                                            {{ formatFieldValue(entry.properties.attributes![key]) }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Updated event -->
                                            <div
                                                v-else-if="entry.event === 'updated' && entry.properties.old && entry.properties.attributes"
                                                class="space-y-2"
                                            >
                                                <div class="grid grid-cols-2 gap-4">
                                                    <div>
                                                        <p class="text-xs font-semibold text-muted-foreground uppercase">
                                                            Before
                                                        </p>
                                                        <div class="mt-1 space-y-1 text-sm">
                                                            <div
                                                                v-for="key in getChangedFields(entry)"
                                                                :key="key"
                                                            >
                                                                <span class="text-xs text-muted-foreground">
                                                                    {{ formatFieldName(key) }}
                                                                </span>
                                                                <p class="font-medium">
                                                                    {{ formatFieldValue(entry.properties.old![key]) }}
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <p class="text-xs font-semibold text-muted-foreground uppercase">
                                                            After
                                                        </p>
                                                        <div class="mt-1 space-y-1 text-sm">
                                                            <div
                                                                v-for="key in getChangedFields(entry)"
                                                                :key="key"
                                                            >
                                                                <span class="text-xs text-muted-foreground">
                                                                    {{ formatFieldName(key) }}
                                                                </span>
                                                                <p class="font-medium">
                                                                    {{ formatFieldValue(entry.properties.attributes![key]) }}
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Deleted event -->
                                            <div
                                                v-else-if="entry.event === 'deleted'"
                                                class="text-sm text-muted-foreground"
                                            >
                                                Record deleted
                                            </div>

                                            <!-- View Record link -->
                                            <div v-if="getModuleLink(entry.log_name)">
                                                <Link
                                                    :href="getModuleLink(entry.log_name)!"
                                                    class="text-xs font-medium text-blue-600 hover:text-blue-800 hover:underline"
                                                >
                                                    View Record
                                                </Link>
                                            </div>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            </template>
                        </template>
                    </TableBody>
                </Table>
            </div>

            <DataTablePagination
                :pagination="pagination"
                :base-url="auditLogIndex().url"
                :current-filters="tableFilters.filters"
            />
        </div>
    </AppLayout>
</template>
