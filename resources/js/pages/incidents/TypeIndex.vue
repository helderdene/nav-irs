<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import { Eye, Pencil, Ticket, Trash2 } from 'lucide-vue-next';
import { computed, h, nextTick, onMounted, ref } from 'vue';

import CardActionMenu from '@/components/CardActionMenu.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import DataTablePagination from '@/components/DataTablePagination.vue';
import FilterBar from '@/components/FilterBar.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useTableFilters } from '@/composables/useTableFilters';
import AppLayout from '@/layouts/AppLayout.vue';
import type { FieldSchemaEntry } from '@/types/admin';
import type { BreadcrumbItem, FilterConfig, PaginationData } from '@/types';
import type { IncidentListingPageProps, IncidentRow } from '@/types/incident';

const props = defineProps<IncidentListingPageProps>();

const page = usePage();
const authRoles = computed(
    () => (page.props.auth as { roles: string[] }).roles,
);
const authUser = computed(
    () => page.props.auth.user as { id: number; operator_id: number | null },
);
const isAdmin = computed(() => authRoles.value.includes('admin'));
const isEnforcer = computed(() => authRoles.value.includes('enforcer'));
const isViewer = computed(() => authRoles.value.includes('viewer'));

function canEdit(record: { operator_id?: number | null }): boolean {
    if (isViewer.value) {
        return false;
    }
    if (isAdmin.value) {
        return true;
    }
    if (isEnforcer.value) {
        return false;
    }
    return (
        authUser.value.operator_id !== null &&
        authUser.value.operator_id === record.operator_id
    );
}

function canDelete(): boolean {
    return isAdmin.value;
}

onMounted(() => {
    const highlightId = page.props.flash?.highlight;
    if (highlightId) {
        nextTick(() => {
            const row = document.getElementById(`row-${highlightId}`);
            if (row) {
                row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                row.classList.add('highlight-pulse');
                setTimeout(() => {
                    row.classList.remove('highlight-pulse');
                }, 3000);
            }
        });
    }
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: props.incidentType.name,
        href: '/incidents/' + props.incidentType.slug,
    },
];

const tableFilters = useTableFilters(
    '/incidents/' + props.incidentType.slug,
    {
        search: props.filters.search ?? null,
        date_from: props.filters.date_from ?? null,
        date_to: props.filters.date_to ?? null,
        barangay_id: props.filters.barangay_id ?? null,
        operator_id: props.filters.operator_id ?? null,
    },
);

const filterConfigs = computed<FilterConfig[]>(() => [
    {
        key: 'search',
        type: 'search',
        label: 'Search',
        placeholder: 'Search doc #, location...',
    },
    { key: 'date_from', type: 'date', label: 'From' },
    { key: 'date_to', type: 'date', label: 'To' },
    {
        key: 'barangay_id',
        type: 'select',
        label: 'Barangay',
        placeholder: 'All Barangays',
        options: props.barangays.map((b) => ({
            value: String(b.id),
            label: b.name,
        })),
    },
    {
        key: 'operator_id',
        type: 'select',
        label: 'Operator',
        placeholder: 'All Operators',
        options: props.operators.map((o) => ({
            value: String(o.id),
            label: o.name,
        })),
    },
]);

function formatDate(dateString: string): string {
    const date = new Date(dateString);
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const year = date.getFullYear();
    return `${month}/${day}/${year}`;
}

function formatCustomFieldValue(
    value: unknown,
    field: FieldSchemaEntry,
): string {
    if (value === null || value === undefined || value === '') {
        return '-';
    }
    if (field.type === 'checkbox') {
        return value ? 'Yes' : 'No';
    }
    if (field.type === 'date') {
        return formatDate(String(value));
    }
    const str = String(value);
    if (field.type === 'textarea' && str.length > 50) {
        return str.substring(0, 50) + '...';
    }
    return str;
}

const columns = computed<ColumnDef<IncidentRow, unknown>[]>(() => {
    const shared: ColumnDef<IncidentRow, unknown>[] = [
        {
            accessorKey: 'doc_number',
            header: 'Doc #',
            enableSorting: true,
            cell: ({ row }) =>
                h('span', { class: 'inline-flex items-center gap-2' }, [
                    h(
                        'span',
                        { class: 'font-mono text-[13px] font-semibold' },
                        row.original.doc_number,
                    ),
                    ...(row.original.ticket_info
                        ? [
                              h(StatusBadge, {
                                  status: row.original.ticket_info.status,
                                  class: 'scale-90',
                              }),
                          ]
                        : []),
                ]),
        },
        {
            accessorKey: 'date',
            header: 'Date',
            enableSorting: true,
            cell: ({ row }) => formatDate(row.original.date),
        },
        {
            id: 'location',
            header: 'Location',
            enableSorting: true,
            cell: ({ row }) => row.original.location ?? '-',
        },
        {
            id: 'barangay',
            header: 'Barangay',
            enableSorting: false,
            cell: ({ row }) => row.original.barangay?.name ?? '-',
        },
        {
            id: 'operator',
            header: 'Operator',
            enableSorting: false,
            cell: ({ row }) => row.original.operator?.name ?? '-',
        },
    ];

    const custom: ColumnDef<IncidentRow, unknown>[] =
        props.displayFields.map((field) => ({
            id: `custom_${field.key}`,
            header: field.label,
            enableSorting: false,
            cell: ({ row }: { row: { original: IncidentRow } }) =>
                formatCustomFieldValue(
                    row.original.custom_fields?.[field.key],
                    field,
                ),
        }));

    const actions: ColumnDef<IncidentRow, unknown> = {
        id: 'actions',
        header: '',
        enableSorting: false,
        cell: ({ row }) => {
            const incident = row.original;
            const buttons = [
                h(
                    'button',
                    {
                        class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                        title: 'View details',
                        onClick: (e: Event) => {
                            e.stopPropagation();
                            openViewModal(incident);
                        },
                    },
                    h(Eye, { class: 'size-4' }),
                ),
            ];
            if (canEdit(incident)) {
                buttons.push(
                    h(
                        'button',
                        {
                            class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                            title: 'Edit incident',
                            onClick: (e: Event) => {
                                e.stopPropagation();
                                navigateToEdit(incident);
                            },
                        },
                        h(Pencil, { class: 'size-4' }),
                    ),
                );
            }
            if (canDelete()) {
                buttons.push(
                    h(
                        'button',
                        {
                            class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-red-100 hover:text-red-600',
                            title: 'Delete incident',
                            onClick: (e: Event) => {
                                e.stopPropagation();
                                openDeleteDialog(incident);
                            },
                        },
                        h(Trash2, { class: 'size-4' }),
                    ),
                );
            }
            return h('div', { class: 'flex items-center gap-1' }, buttons);
        },
    };

    return [...shared, ...custom, actions];
});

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

    router.get('/incidents/' + props.incidentType.slug, params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

const sortOptions = [
    { id: 'doc_number', label: 'Doc #' },
    { id: 'date', label: 'Date' },
    { id: 'location', label: 'Location' },
];

const pagination = computed<PaginationData>(() => ({
    current_page: props.incidents.current_page,
    last_page: props.incidents.last_page,
    per_page: props.incidents.per_page,
    total: props.incidents.total,
    from: props.incidents.from ?? 0,
    to: props.incidents.to ?? 0,
}));

// Mobile display: first 2 non-photo fields
const mobileDisplayFields = computed(() =>
    props.displayFields.slice(0, 2),
);

// All non-photo fields for view modal (from full field_schema)
const allNonPhotoFields = computed(() =>
    [...(props.incidentType.field_schema ?? [])]
        .filter((f) => f.type !== 'photo')
        .sort((a, b) => a.sort_order - b.sort_order),
);

// Photo fields from field_schema
const photoFields = computed(() =>
    [...(props.incidentType.field_schema ?? [])]
        .filter((f) => f.type === 'photo')
        .sort((a, b) => a.sort_order - b.sort_order),
);

function hasAnyPhotos(incident: IncidentRow): boolean {
    if (!incident.photo_urls) {
        return false;
    }
    return Object.values(incident.photo_urls).some((url) => !!url);
}

// View modal state
const viewModalOpen = ref(false);
const selectedIncident = ref<IncidentRow | null>(null);

function openViewModal(item: IncidentRow): void {
    selectedIncident.value = item;
    viewModalOpen.value = true;
}

function navigateToEdit(item: IncidentRow): void {
    router.visit('/incidents/' + item.id + '/edit');
}

// Delete state
const deleteDialogOpen = ref(false);
const deleteTarget = ref<IncidentRow | null>(null);

function openDeleteDialog(item: IncidentRow): void {
    deleteTarget.value = item;
    deleteDialogOpen.value = true;
}

function confirmDelete(): void {
    if (!deleteTarget.value) {
        return;
    }
    router.delete('/incidents/' + deleteTarget.value.id, {
        preserveScroll: true,
        onSuccess: () => {
            deleteDialogOpen.value = false;
            deleteTarget.value = null;
            if (viewModalOpen.value) {
                viewModalOpen.value = false;
                selectedIncident.value = null;
            }
        },
    });
}

// Lightbox state
const lightboxOpen = ref(false);
const lightboxUrl = ref('');

// Create Ticket dialog state
const ticketDialogOpen = ref(false);
const ticketSourceType = ref('cctv');
const ticketReporterName = ref('');
const ticketReporterPhone = ref('');
const ticketIncidentId = ref<number | null>(null);

const sourceTypeOptions = [
    { value: 'cctv', label: 'CCTV Monitoring' },
    { value: 'public', label: 'Public Report' },
    { value: 'responder', label: 'Responder Report' },
    { value: 'barangay', label: 'Barangay Report' },
];

function openTicketDialog(incident: IncidentRow): void {
    ticketIncidentId.value = incident.id;
    ticketSourceType.value = 'cctv';
    ticketReporterName.value = '';
    ticketReporterPhone.value = '';
    ticketDialogOpen.value = true;
}

function submitCreateTicket(): void {
    if (!ticketIncidentId.value) return;
    ticketDialogOpen.value = false;
    viewModalOpen.value = false;
    router.post(`/incidents/${ticketIncidentId.value}/create-ticket`, {
        source_type: ticketSourceType.value,
        reporter_name: ticketReporterName.value || null,
        reporter_phone: ticketReporterPhone.value || null,
    }, {
        preserveScroll: true,
    });
}

function openLightbox(url: string): void {
    lightboxUrl.value = url;
    lightboxOpen.value = true;
}
</script>

<template>
    <Head :title="incidentType.name" />
    <AppLayout :breadcrumbs="breadcrumbs">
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

            <DataTable
                :columns="columns"
                :data="incidents.data"
                :sorting="sorting"
                :sort-options="sortOptions"
                @update:sorting="handleSortingChange"
                @row-click="openViewModal"
            >
                <template #card="{ item }">
                    <div
                        class="cursor-pointer rounded-[10px] border bg-white p-4 transition-colors active:bg-muted/50"
                        @click="openViewModal(item as IncidentRow)"
                    >
                        <div class="flex items-start justify-between">
                            <div class="min-w-0 flex-1">
                                <p class="font-mono text-sm font-semibold">
                                    {{ (item as IncidentRow).doc_number }}
                                    <StatusBadge v-if="(item as IncidentRow).ticket_info" :status="(item as IncidentRow).ticket_info!.status" class="ml-2 scale-90" />
                                </p>
                                <p
                                    class="mt-0.5 text-xs text-muted-foreground"
                                >
                                    {{
                                        formatDate(
                                            (item as IncidentRow).date,
                                        )
                                    }}
                                </p>
                            </div>
                            <CardActionMenu
                                :can-edit="canEdit(item as IncidentRow)"
                                :can-delete="canDelete()"
                                @edit="
                                    navigateToEdit(item as IncidentRow)
                                "
                                @delete="
                                    openDeleteDialog(item as IncidentRow)
                                "
                            >
                                <template #default>
                                    <button
                                        class="flex w-full items-center gap-2 px-2 py-1.5 text-sm"
                                        @click.stop="
                                            openViewModal(
                                                item as IncidentRow,
                                            )
                                        "
                                    >
                                        <Eye class="size-4" />
                                        View
                                    </button>
                                </template>
                            </CardActionMenu>
                        </div>
                        <div
                            class="mt-2 space-y-1 text-sm text-muted-foreground"
                        >
                            <p
                                v-for="field in mobileDisplayFields"
                                :key="field.key"
                            >
                                <span class="text-xs"
                                    >{{ field.label }}:</span
                                >
                                {{
                                    formatCustomFieldValue(
                                        (item as IncidentRow)
                                            .custom_fields?.[field.key],
                                        field,
                                    )
                                }}
                            </p>
                        </div>
                        <div
                            class="mt-2 flex items-center gap-2 text-xs text-muted-foreground"
                        >
                            <span>{{
                                (item as IncidentRow).barangay?.name ??
                                '-'
                            }}</span>
                            <span class="text-border">|</span>
                            <span>{{
                                (item as IncidentRow).operator?.name ??
                                '-'
                            }}</span>
                        </div>
                    </div>
                </template>
            </DataTable>

            <DataTablePagination
                :pagination="pagination"
                :base-url="'/incidents/' + incidentType.slug"
                :current-filters="tableFilters.filters"
            />
        </div>

        <!-- View Modal -->
        <Dialog v-model:open="viewModalOpen">
            <DialogContent class="max-h-[85vh] max-w-lg overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>
                        {{ incidentType.name }} Details
                    </DialogTitle>
                    <DialogDescription>
                        {{ selectedIncident?.doc_number }}
                    </DialogDescription>
                </DialogHeader>

                <div v-if="selectedIncident" class="space-y-4">
                    <!-- Incident Info section -->
                    <div>
                        <h4 class="mb-2 text-sm font-semibold">
                            Incident Info
                        </h4>
                        <div
                            class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm"
                        >
                            <div>
                                <span class="text-muted-foreground"
                                    >Doc #</span
                                >
                                <p class="font-mono font-medium">
                                    {{ selectedIncident.doc_number }}
                                </p>
                            </div>
                            <div>
                                <span class="text-muted-foreground"
                                    >Date</span
                                >
                                <p class="font-medium">
                                    {{
                                        formatDate(selectedIncident.date)
                                    }}
                                </p>
                            </div>
                            <div>
                                <span class="text-muted-foreground"
                                    >Location</span
                                >
                                <p class="font-medium">
                                    {{
                                        selectedIncident.location ?? '-'
                                    }}
                                </p>
                            </div>
                            <div>
                                <span class="text-muted-foreground"
                                    >Barangay</span
                                >
                                <p class="font-medium">
                                    {{
                                        selectedIncident.barangay
                                            ?.name ?? '-'
                                    }}
                                </p>
                            </div>
                            <div>
                                <span class="text-muted-foreground"
                                    >Operator</span
                                >
                                <p class="font-medium">
                                    {{
                                        selectedIncident.operator
                                            ?.name ?? '-'
                                    }}
                                </p>
                            </div>
                            <div v-if="selectedIncident.time">
                                <span class="text-muted-foreground"
                                    >Time</span
                                >
                                <p class="font-medium">
                                    {{ selectedIncident.time }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Type Details section -->
                    <div class="border-t pt-4">
                        <h4 class="mb-2 text-sm font-semibold">
                            {{ incidentType.name }} Details
                        </h4>
                        <div
                            class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm"
                        >
                            <div
                                v-for="field in allNonPhotoFields"
                                :key="field.key"
                                :class="{
                                    'col-span-2':
                                        field.type === 'textarea',
                                }"
                            >
                                <span class="text-muted-foreground">{{
                                    field.label
                                }}</span>
                                <p
                                    class="font-medium"
                                    :class="{
                                        'whitespace-pre-line':
                                            field.type === 'textarea',
                                    }"
                                >
                                    {{
                                        formatCustomFieldValue(
                                            selectedIncident
                                                .custom_fields?.[
                                                field.key
                                            ],
                                            field,
                                        )
                                    }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Notes section -->
                    <div
                        v-if="selectedIncident.notes"
                        class="border-t pt-4"
                    >
                        <h4 class="mb-2 text-sm font-semibold">Notes</h4>
                        <p class="whitespace-pre-line text-sm">
                            {{ selectedIncident.notes }}
                        </p>
                    </div>

                    <!-- Photos section -->
                    <div
                        v-if="
                            photoFields.length > 0 &&
                            hasAnyPhotos(selectedIncident)
                        "
                        class="border-t pt-4"
                    >
                        <h4 class="mb-2 text-sm font-semibold">Photos</h4>
                        <div class="flex flex-wrap gap-3">
                            <div
                                v-for="pf in photoFields"
                                :key="pf.key"
                            >
                                <img
                                    v-if="
                                        selectedIncident.photo_urls?.[
                                            pf.key
                                        ]
                                    "
                                    :src="
                                        selectedIncident.photo_urls[
                                            pf.key
                                        ]
                                    "
                                    :alt="pf.label"
                                    class="size-[120px] cursor-pointer rounded-lg border object-cover hover:opacity-80"
                                    @click="
                                        openLightbox(
                                            selectedIncident.photo_urls[
                                                pf.key
                                            ],
                                        )
                                    "
                                />
                                <p
                                    class="mt-1 text-center text-xs text-muted-foreground"
                                >
                                    {{ pf.label }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Ticket section -->
                    <div
                        v-if="selectedIncident.ticket_info"
                        class="border-t pt-4"
                    >
                        <h4 class="mb-2 text-sm font-semibold">Ticket</h4>
                        <div
                            class="flex items-center gap-3 text-sm"
                        >
                            <span class="font-mono font-medium">{{
                                selectedIncident.ticket_info
                                    .tracking_number
                            }}</span>
                            <StatusBadge :status="selectedIncident.ticket_info.status" />
                            <Button variant="link" size="sm" as-child>
                                <Link
                                    :href="
                                        '/tickets/' +
                                        selectedIncident.ticket_info
                                            .id
                                    "
                                    >View Ticket</Link
                                >
                            </Button>
                        </div>
                    </div>
                </div>

                <!-- Footer with Edit/Delete buttons -->
                <DialogFooter
                    class="flex flex-wrap gap-2 border-t pt-4"
                >
                    <Button
                        v-if="selectedIncident && !selectedIncident.ticket_info && isAdmin"
                        variant="outline"
                        size="sm"
                        @click="openTicketDialog(selectedIncident!)"
                    >
                        <Ticket class="mr-1.5 size-4" />
                        Create Ticket
                    </Button>
                    <Button
                        v-if="
                            selectedIncident &&
                            canEdit(selectedIncident)
                        "
                        variant="outline"
                        size="sm"
                        @click="navigateToEdit(selectedIncident!)"
                    >
                        <Pencil class="mr-1.5 size-4" />
                        Edit
                    </Button>
                    <Button
                        v-if="canDelete()"
                        variant="outline"
                        size="sm"
                        class="text-destructive"
                        @click="openDeleteDialog(selectedIncident!)"
                    >
                        <Trash2 class="mr-1.5 size-4" />
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Lightbox Dialog -->
        <Dialog v-model:open="lightboxOpen">
            <DialogContent
                class="flex max-w-4xl items-center justify-center border-none bg-transparent p-0 shadow-none"
            >
                <img
                    :src="lightboxUrl"
                    alt="Full size photo"
                    class="max-h-[80vh] max-w-full rounded-lg object-contain"
                />
            </DialogContent>
        </Dialog>

        <!-- Create Ticket Dialog -->
        <Dialog v-model:open="ticketDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Create Ticket</DialogTitle>
                    <DialogDescription>
                        Create a trackable ticket for this incident.
                    </DialogDescription>
                </DialogHeader>
                <div class="space-y-4 py-4">
                    <div>
                        <label for="ticket_source_type" class="text-sm font-medium">Source Type <span class="text-red-500">*</span></label>
                        <select
                            id="ticket_source_type"
                            v-model="ticketSourceType"
                            class="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs"
                        >
                            <option v-for="opt in sourceTypeOptions" :key="opt.value" :value="opt.value">
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label for="ticket_reporter_name" class="text-sm font-medium">Reporter Name</label>
                        <input
                            id="ticket_reporter_name"
                            v-model="ticketReporterName"
                            type="text"
                            placeholder="Optional"
                            class="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs placeholder:text-muted-foreground"
                        />
                    </div>
                    <div>
                        <label for="ticket_reporter_phone" class="text-sm font-medium">Reporter Phone</label>
                        <input
                            id="ticket_reporter_phone"
                            v-model="ticketReporterPhone"
                            type="text"
                            placeholder="Optional"
                            class="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs placeholder:text-muted-foreground"
                        />
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" size="sm" @click="ticketDialogOpen = false">Cancel</Button>
                    <Button size="sm" @click="submitCreateTicket">
                        <Ticket class="mr-1.5 size-4" />
                        Create Ticket
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Delete Confirmation -->
        <ConfirmDialog
            :open="deleteDialogOpen"
            title="Delete Incident"
            message="Are you sure you want to delete this record? This action cannot be undone."
            confirm-label="Delete Incident"
            variant="destructive"
            @update:open="deleteDialogOpen = $event"
            @confirm="confirmDelete"
        />
    </AppLayout>
</template>
