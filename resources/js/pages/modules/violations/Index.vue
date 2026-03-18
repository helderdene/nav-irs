<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import { Download, Eye, Pencil, Trash2 } from 'lucide-vue-next';
import { computed, h, nextTick, onMounted, ref } from 'vue';

import {
    update,
    destroy,
    exportWithOvr,
    exportNoOvr,
} from '@/actions/App/Http/Controllers/ViolationController';

// Legacy route stub (listing route removed in Phase 25)
const violationsIndex = () => ({ url: '/violations' });
import CardActionMenu from '@/components/CardActionMenu.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import DataTablePagination from '@/components/DataTablePagination.vue';
import FilterBar from '@/components/FilterBar.vue';
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';
import FormTextarea from '@/components/FormTextarea.vue';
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
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useTableFilters } from '@/composables/useTableFilters';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, FilterConfig, PaginationData } from '@/types';
import type { ViolationData, ViolationPageProps } from '@/types/violation';

const props = defineProps<ViolationPageProps>();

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
    { title: 'Traffic Violations', href: violationsIndex().url },
];

const currentTab = computed(() => props.tab);

function switchTab(newTab: string | number): void {
    router.get(
        violationsIndex().url,
        { tab: String(newTab) },
        {
            preserveState: false,
            preserveScroll: false,
        },
    );
}

const tableFilters = useTableFilters(violationsIndex().url, {
    tab: props.tab,
    date_from: props.filters.date_from ?? null,
    date_to: props.filters.date_to ?? null,
    violation_type: props.filters.violation_type ?? null,
    barangay_id: props.filters.barangay_id ?? null,
});

const filterConfigs: FilterConfig[] = [
    { key: 'date_from', type: 'date', label: 'From' },
    { key: 'date_to', type: 'date', label: 'To' },
    {
        key: 'violation_type',
        type: 'select',
        label: 'Violation Type',
        placeholder: 'All Types',
        options: props.violationTypes.map((vt) => ({ value: vt, label: vt })),
    },
    {
        key: 'barangay_id',
        type: 'select',
        label: 'Barangay',
        placeholder: 'All Barangays',
        options: props.barangays.map((b) => ({
            value: b.id.toString(),
            label: b.name,
        })),
    },
];

const sorting = ref<SortingState>([]);

function handleSortingChange(newSorting: SortingState): void {
    sorting.value = newSorting;

    const sort = newSorting.length > 0 ? newSorting[0] : null;
    const params: Record<string, string> = {};

    params.tab = props.tab;

    Object.entries(tableFilters.filters).forEach(([k, v]) => {
        if (v) {
            params[k] = v;
        }
    });

    if (sort) {
        params.sort = sort.id;
        params.direction = sort.desc ? 'desc' : 'asc';
    }

    router.get(violationsIndex().url, params, {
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

function truncate(text: string | null, maxLength: number): string {
    if (!text) {
        return '-';
    }
    return text.length > maxLength
        ? text.substring(0, maxLength) + '...'
        : text;
}

const withOvrColumns: ColumnDef<ViolationData, unknown>[] = [
    {
        accessorKey: 'doc_number',
        header: 'Doc #',
        enableSorting: true,
    },
    {
        accessorKey: 'violation_date',
        header: 'Date',
        enableSorting: true,
        cell: ({ row }) => formatDate(row.original.violation_date),
    },
    {
        accessorKey: 'violation_type',
        header: 'Violation Type',
        enableSorting: true,
    },
    {
        accessorKey: 'vehicle_type',
        header: 'Vehicle Type',
        enableSorting: true,
        cell: ({ row }) => row.original.vehicle_type ?? '-',
    },
    {
        accessorKey: 'plate_number',
        header: 'Plate #',
        enableSorting: true,
        cell: ({ row }) => row.original.plate_number ?? '-',
    },
    {
        id: 'location',
        header: 'Location',
        enableSorting: false,
        cell: ({ row }) => row.original.location ?? '-',
    },
    {
        accessorKey: 'enforcer_name',
        header: 'Enforcer',
        enableSorting: true,
        cell: ({ row }) => row.original.enforcer_name ?? '-',
    },
    {
        accessorKey: 'ovr_number',
        header: 'OVR #',
        enableSorting: true,
        cell: ({ row }) => row.original.ovr_number ?? '-',
    },
    {
        id: 'operator',
        header: 'Operator',
        enableSorting: false,
        cell: ({ row }) => row.original.operator?.name ?? '-',
    },
    {
        id: 'actions',
        header: 'Actions',
        enableSorting: false,
        cell: ({ row }) => {
            const violation = row.original;
            const buttons = [
                h(
                    'button',
                    {
                        class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                        title: 'View details',
                        onClick: () => openViewModal(violation),
                    },
                    h(Eye, { class: 'size-4' }),
                ),
            ];
            if (canEdit(violation)) {
                buttons.push(
                    h(
                        'button',
                        {
                            class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                            title: 'Edit violation',
                            onClick: () => openEditModal(violation),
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
                            title: 'Delete violation',
                            onClick: () => openDeleteDialog(violation),
                        },
                        h(Trash2, { class: 'size-4' }),
                    ),
                );
            }
            return h('div', { class: 'flex items-center gap-1' }, buttons);
        },
    },
];

const withoutOvrColumns: ColumnDef<ViolationData, unknown>[] = [
    {
        accessorKey: 'doc_number',
        header: 'Doc #',
        enableSorting: true,
    },
    {
        accessorKey: 'violation_date',
        header: 'Date',
        enableSorting: true,
        cell: ({ row }) => formatDate(row.original.violation_date),
    },
    {
        accessorKey: 'violation_type',
        header: 'Violation Type',
        enableSorting: true,
    },
    {
        accessorKey: 'vehicle_type',
        header: 'Vehicle Type',
        enableSorting: true,
        cell: ({ row }) => row.original.vehicle_type ?? '-',
    },
    {
        accessorKey: 'plate_number',
        header: 'Plate #',
        enableSorting: true,
        cell: ({ row }) => row.original.plate_number ?? '-',
    },
    {
        id: 'location',
        header: 'Location',
        enableSorting: false,
        cell: ({ row }) => row.original.location ?? '-',
    },
    {
        accessorKey: 'outcome',
        header: 'Outcome',
        enableSorting: true,
        cell: ({ row }) =>
            row.original.outcome
                ? h(StatusBadge, {
                      status: row.original.outcome.toLowerCase(),
                  })
                : '-',
    },
    {
        id: 'action_taken',
        header: 'Action Taken',
        enableSorting: false,
        cell: ({ row }) => truncate(row.original.action_taken, 40),
    },
    {
        id: 'operator',
        header: 'Operator',
        enableSorting: false,
        cell: ({ row }) => row.original.operator?.name ?? '-',
    },
    {
        id: 'actions',
        header: 'Actions',
        enableSorting: false,
        cell: ({ row }) => {
            const violation = row.original;
            const buttons = [
                h(
                    'button',
                    {
                        class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                        title: 'View details',
                        onClick: () => openViewModal(violation),
                    },
                    h(Eye, { class: 'size-4' }),
                ),
            ];
            if (canEdit(violation)) {
                buttons.push(
                    h(
                        'button',
                        {
                            class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                            title: 'Edit violation',
                            onClick: () => openEditModal(violation),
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
                            title: 'Delete violation',
                            onClick: () => openDeleteDialog(violation),
                        },
                        h(Trash2, { class: 'size-4' }),
                    ),
                );
            }
            return h('div', { class: 'flex items-center gap-1' }, buttons);
        },
    },
];

const columns = computed(() =>
    currentTab.value === 'with-ovr' ? withOvrColumns : withoutOvrColumns,
);

const pagination = computed<PaginationData>(() => ({
    current_page: props.violations.current_page,
    last_page: props.violations.last_page,
    per_page: props.violations.per_page,
    total: props.violations.total,
    from: props.violations.from ?? 0,
    to: props.violations.to ?? 0,
}));

const exportUrl = computed(() => {
    const base =
        currentTab.value === 'with-ovr'
            ? exportWithOvr().url
            : exportNoOvr().url;
    const params = new URLSearchParams();
    Object.entries(tableFilters.filters).forEach(([k, v]) => {
        if (v && k !== 'tab') {
            params.set(k, v);
        }
    });
    const qs = params.toString();
    return base + (qs ? '?' + qs : '');
});

function handleExport(): void {
    window.location.href = exportUrl.value;
}

const showViewModal = ref(false);
const showEditModal = ref(false);
const showLightbox = ref(false);
const showDeleteDialog = ref(false);
const selectedViolation = ref<ViolationData | null>(null);
const lightboxUrl = ref('');

function openDeleteDialog(violation: ViolationData): void {
    selectedViolation.value = violation;
    showDeleteDialog.value = true;
}

function handleDeleteConfirm(): void {
    if (!selectedViolation.value) {
        return;
    }
    router.delete(destroy(selectedViolation.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteDialog.value = false;
        },
    });
}

function openViewModal(violation: ViolationData): void {
    selectedViolation.value = violation;
    showViewModal.value = true;
}

function openEditModal(violation: ViolationData): void {
    selectedViolation.value = violation;
    editForm.violation_type = violation.violation_type;
    editForm.vehicle_type = violation.vehicle_type ?? '';
    editForm.plate_number = violation.plate_number ?? '';
    editForm.location = violation.location ?? '';
    editForm.barangay_id = violation.barangay_id.toString();
    editForm.operator_id = violation.operator_id?.toString() ?? '';
    editForm.notes = violation.notes ?? '';

    if (violation.has_ovr) {
        editForm.enforcer_name = violation.enforcer_name ?? '';
        editForm.ovr_number = violation.ovr_number ?? '';
    } else {
        editForm.outcome = violation.outcome ?? '';
        editForm.action_taken = violation.action_taken ?? '';
    }

    editForm.photo_before = null;
    editForm.photo_after = null;
    editForm.ovr_photo = null;

    showEditModal.value = true;
}

function openLightbox(url: string): void {
    lightboxUrl.value = url;
    showLightbox.value = true;
}

const editForm = useForm({
    violation_type: '',
    vehicle_type: '',
    plate_number: '',
    enforcer_name: '',
    ovr_number: '',
    outcome: '',
    action_taken: '',
    location: '',
    barangay_id: '',
    operator_id: '',
    notes: '',
    photo_before: null as File | null,
    photo_after: null as File | null,
    ovr_photo: null as File | null,
});

function submitEdit(): void {
    if (!selectedViolation.value) {
        return;
    }
    router.post(
        update(selectedViolation.value.id).url,
        {
            _method: 'put',
            violation_type: editForm.violation_type,
            vehicle_type: editForm.vehicle_type || null,
            plate_number: editForm.plate_number || null,
            location: editForm.location || null,
            barangay_id: editForm.barangay_id,
            operator_id: editForm.operator_id || null,
            notes: editForm.notes || null,
            enforcer_name: editForm.enforcer_name || null,
            ovr_number: editForm.ovr_number || null,
            outcome: editForm.outcome || null,
            action_taken: editForm.action_taken || null,
            photo_before: editForm.photo_before,
            photo_after: editForm.photo_after,
            ovr_photo: editForm.ovr_photo,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                showEditModal.value = false;
            },
        },
    );
}

function handlePhotoChange(
    event: Event,
    field: 'photo_before' | 'photo_after' | 'ovr_photo',
): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    editForm[field] = file;
}

const viewPhotos = computed(() => {
    if (!selectedViolation.value) {
        return [];
    }
    const v = selectedViolation.value;
    if (v.has_ovr) {
        return [
            { label: 'Before Photo', url: v.photo_before_url },
            { label: 'After Photo', url: v.photo_after_url },
            { label: 'OVR Photo', url: v.ovr_photo_url },
        ].filter((p) => p.url);
    }
    return [{ label: 'Scene Photo', url: v.photo_before_url }].filter(
        (p) => p.url,
    );
});

const barangayOptions = computed(() =>
    props.barangays.map((b) => ({
        value: b.id.toString(),
        label: b.name,
    })),
);

const operatorOptions = computed(() =>
    props.operators.map((o) => ({
        value: o.id.toString(),
        label: o.name,
    })),
);

const violationTypeOptions = computed(() =>
    props.violationTypes.map((vt) => ({ value: vt, label: vt })),
);

const vehicleTypeOptions = computed(() =>
    props.vehicleTypes.map((vt) => ({ value: vt, label: vt })),
);

const outcomeOptions = [
    { value: 'Resolved', label: 'Resolved' },
    { value: 'Unresolved', label: 'Unresolved' },
    { value: 'Pending', label: 'Pending' },
];

const sortOptions = [
    { id: 'doc_number', label: 'Doc #' },
    { id: 'violation_date', label: 'Date' },
    { id: 'violation_type', label: 'Violation Type' },
    { id: 'plate_number', label: 'Plate #' },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Traffic Violations" />

        <template #actions>
            <Button variant="outline" size="sm" @click="handleExport">
                <Download class="mr-1.5 size-4" />
                Export
            </Button>
        </template>

        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <Tabs :model-value="currentTab" @update:model-value="switchTab">
                <TabsList>
                    <TabsTrigger value="with-ovr">With OVR</TabsTrigger>
                    <TabsTrigger value="without-ovr">Without OVR</TabsTrigger>
                </TabsList>
            </Tabs>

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
                :data="props.violations.data"
                :sorting="sorting"
                :sort-options="sortOptions"
                @update:sorting="handleSortingChange"
            >
                <template #card="{ item }">
                    <div
                        class="cursor-pointer rounded-[10px] border bg-white p-4 transition-colors active:bg-muted/50"
                        @click="openViewModal(item as ViolationData)"
                    >
                        <div class="flex items-start justify-between">
                            <div class="min-w-0 flex-1">
                                <p class="font-mono text-sm font-semibold">
                                    {{ (item as ViolationData).doc_number }}
                                </p>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    {{
                                        formatDate(
                                            (item as ViolationData)
                                                .violation_date,
                                        )
                                    }}
                                </p>
                            </div>
                            <CardActionMenu
                                :can-edit="canEdit(item as ViolationData)"
                                :can-delete="canDelete()"
                                @edit="openEditModal(item as ViolationData)"
                                @delete="
                                    openDeleteDialog(item as ViolationData)
                                "
                            />
                        </div>
                        <div
                            class="mt-2 space-y-1 text-sm text-muted-foreground"
                        >
                            <p>{{ (item as ViolationData).violation_type }}</p>
                            <p>
                                {{
                                    (item as ViolationData).plate_number ?? '-'
                                }}
                            </p>
                            <p v-if="currentTab === 'with-ovr'">
                                {{
                                    (item as ViolationData).enforcer_name ?? '-'
                                }}
                            </p>
                        </div>
                        <div
                            v-if="
                                currentTab === 'without-ovr' &&
                                (item as ViolationData).outcome
                            "
                            class="mt-2"
                        >
                            <StatusBadge
                                :status="
                                    (
                                        item as ViolationData
                                    ).outcome!.toLowerCase()
                                "
                            />
                        </div>
                    </div>
                </template>
            </DataTable>

            <DataTablePagination
                :pagination="pagination"
                :base-url="violationsIndex().url"
                :current-filters="tableFilters.filters"
            />
        </div>

        <!-- View Modal -->
        <Dialog v-model:open="showViewModal">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Violation Details</DialogTitle>
                    <DialogDescription>
                        {{ selectedViolation?.doc_number }}
                    </DialogDescription>
                </DialogHeader>
                <div v-if="selectedViolation" class="space-y-4">
                    <div class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        <div>
                            <span class="text-muted-foreground">Doc #</span>
                            <p class="font-medium">
                                {{ selectedViolation.doc_number }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Date</span>
                            <p class="font-medium">
                                {{
                                    formatDate(selectedViolation.violation_date)
                                }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground"
                                >Violation Type</span
                            >
                            <p class="font-medium">
                                {{ selectedViolation.violation_type }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground"
                                >Vehicle Type</span
                            >
                            <p class="font-medium">
                                {{ selectedViolation.vehicle_type ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Plate #</span>
                            <p class="font-medium">
                                {{ selectedViolation.plate_number ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Location</span>
                            <p class="font-medium">
                                {{ selectedViolation.location ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Barangay</span>
                            <p class="font-medium">
                                {{ selectedViolation.barangay?.name ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Operator</span>
                            <p class="font-medium">
                                {{ selectedViolation.operator?.name ?? '-' }}
                            </p>
                        </div>

                        <template v-if="selectedViolation.has_ovr">
                            <div>
                                <span class="text-muted-foreground"
                                    >Enforcer</span
                                >
                                <p class="font-medium">
                                    {{ selectedViolation.enforcer_name ?? '-' }}
                                </p>
                            </div>
                            <div>
                                <span class="text-muted-foreground">OVR #</span>
                                <p class="font-medium">
                                    {{ selectedViolation.ovr_number ?? '-' }}
                                </p>
                            </div>
                        </template>

                        <template v-else>
                            <div>
                                <span class="text-muted-foreground"
                                    >Outcome</span
                                >
                                <div class="mt-0.5">
                                    <StatusBadge
                                        v-if="selectedViolation.outcome"
                                        :status="
                                            selectedViolation.outcome.toLowerCase()
                                        "
                                    />
                                    <span v-else class="font-medium">-</span>
                                </div>
                            </div>
                            <div>
                                <span class="text-muted-foreground"
                                    >Action Taken</span
                                >
                                <p class="font-medium">
                                    {{ selectedViolation.action_taken ?? '-' }}
                                </p>
                            </div>
                        </template>
                    </div>

                    <div v-if="selectedViolation.notes" class="text-sm">
                        <span class="text-muted-foreground">Notes</span>
                        <p class="font-medium whitespace-pre-line">
                            {{ selectedViolation.notes }}
                        </p>
                    </div>

                    <div
                        v-if="viewPhotos.length > 0"
                        class="border-t pt-4 text-sm"
                    >
                        <span class="text-muted-foreground">Photos</span>
                        <div class="mt-2 flex flex-wrap gap-3">
                            <div
                                v-for="photo in viewPhotos"
                                :key="photo.label"
                                class="cursor-pointer"
                                @click="openLightbox(photo.url!)"
                            >
                                <img
                                    :src="photo.url!"
                                    :alt="photo.label"
                                    class="size-[120px] rounded-lg border object-cover transition-opacity hover:opacity-80"
                                />
                                <p
                                    class="mt-1 text-center text-xs text-muted-foreground"
                                >
                                    {{ photo.label }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2 border-t pt-4">
                        <Button
                            v-if="canEdit(selectedViolation!)"
                            size="sm"
                            variant="outline"
                            @click="
                                showViewModal = false;
                                openEditModal(selectedViolation!);
                            "
                        >
                            <Pencil class="mr-1.5 size-4" />
                            Edit
                        </Button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>

        <!-- Edit Modal -->
        <Dialog v-model:open="showEditModal">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Edit Violation</DialogTitle>
                    <DialogDescription>
                        Update violation details for
                        {{ selectedViolation?.doc_number }}.
                    </DialogDescription>
                </DialogHeader>
                <form
                    v-if="selectedViolation"
                    class="space-y-4"
                    @submit.prevent="submitEdit"
                >
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormSelect
                            id="edit-violation-type"
                            v-model="editForm.violation_type"
                            label="Violation Type"
                            :error="editForm.errors.violation_type"
                            required
                            :options="violationTypeOptions"
                            placeholder="Select type..."
                        />
                        <FormSelect
                            id="edit-vehicle-type"
                            v-model="editForm.vehicle_type"
                            label="Vehicle Type"
                            :error="editForm.errors.vehicle_type"
                            :options="vehicleTypeOptions"
                            placeholder="Select vehicle..."
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="edit-plate-number"
                            v-model="editForm.plate_number"
                            label="Plate #"
                            :error="editForm.errors.plate_number"
                        />
                        <FormField
                            id="edit-location"
                            v-model="editForm.location"
                            label="Location"
                            :error="editForm.errors.location"
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormSelect
                            id="edit-barangay"
                            v-model="editForm.barangay_id"
                            label="Barangay"
                            :error="editForm.errors.barangay_id"
                            required
                            :options="barangayOptions"
                            placeholder="Select barangay..."
                        />
                        <FormSelect
                            id="edit-operator"
                            v-model="editForm.operator_id"
                            label="Operator"
                            :error="editForm.errors.operator_id"
                            :options="operatorOptions"
                            placeholder="Select operator..."
                        />
                    </div>

                    <template v-if="selectedViolation.has_ovr">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <FormField
                                id="edit-enforcer-name"
                                v-model="editForm.enforcer_name"
                                label="Enforcer"
                                :error="editForm.errors.enforcer_name"
                            />
                            <FormField
                                id="edit-ovr-number"
                                v-model="editForm.ovr_number"
                                label="OVR #"
                                :error="editForm.errors.ovr_number"
                            />
                        </div>
                    </template>

                    <template v-else>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <FormSelect
                                id="edit-outcome"
                                v-model="editForm.outcome"
                                label="Outcome"
                                :error="editForm.errors.outcome"
                                :options="outcomeOptions"
                                placeholder="Select outcome..."
                            />
                        </div>
                        <FormTextarea
                            id="edit-action-taken"
                            v-model="editForm.action_taken"
                            label="Action Taken"
                            :error="editForm.errors.action_taken"
                        />
                    </template>

                    <FormTextarea
                        id="edit-notes"
                        v-model="editForm.notes"
                        label="Notes"
                        :error="editForm.errors.notes"
                    />

                    <div class="space-y-2">
                        <p class="text-sm font-medium">Photos</p>
                        <div class="flex flex-wrap gap-3">
                            <div
                                v-if="selectedViolation.photo_before_url"
                                class="text-center"
                            >
                                <img
                                    :src="selectedViolation.photo_before_url"
                                    alt="Before"
                                    class="size-[100px] rounded-lg border object-cover"
                                />
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{
                                        selectedViolation.has_ovr
                                            ? 'Before'
                                            : 'Scene'
                                    }}
                                </p>
                            </div>
                            <div
                                v-if="
                                    selectedViolation.has_ovr &&
                                    selectedViolation.photo_after_url
                                "
                                class="text-center"
                            >
                                <img
                                    :src="selectedViolation.photo_after_url"
                                    alt="After"
                                    class="size-[100px] rounded-lg border object-cover"
                                />
                                <p class="mt-1 text-xs text-muted-foreground">
                                    After
                                </p>
                            </div>
                            <div
                                v-if="
                                    selectedViolation.has_ovr &&
                                    selectedViolation.ovr_photo_url
                                "
                                class="text-center"
                            >
                                <img
                                    :src="selectedViolation.ovr_photo_url"
                                    alt="OVR"
                                    class="size-[100px] rounded-lg border object-cover"
                                />
                                <p class="mt-1 text-xs text-muted-foreground">
                                    OVR
                                </p>
                            </div>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Add new photos (existing photos cannot be removed)
                        </p>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label
                                    class="mb-1 block text-sm text-muted-foreground"
                                >
                                    {{
                                        selectedViolation.has_ovr
                                            ? 'Before Photo'
                                            : 'Scene Photo'
                                    }}
                                </label>
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="w-full text-sm"
                                    @change="
                                        handlePhotoChange(
                                            $event,
                                            'photo_before',
                                        )
                                    "
                                />
                            </div>
                            <div v-if="selectedViolation.has_ovr">
                                <label
                                    class="mb-1 block text-sm text-muted-foreground"
                                >
                                    After Photo
                                </label>
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="w-full text-sm"
                                    @change="
                                        handlePhotoChange($event, 'photo_after')
                                    "
                                />
                            </div>
                            <div v-if="selectedViolation.has_ovr">
                                <label
                                    class="mb-1 block text-sm text-muted-foreground"
                                >
                                    OVR Photo
                                </label>
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="w-full text-sm"
                                    @change="
                                        handlePhotoChange($event, 'ovr_photo')
                                    "
                                />
                            </div>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="showEditModal = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="editForm.processing">
                            Save Changes
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Lightbox Dialog -->
        <Dialog v-model:open="showLightbox">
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

        <!-- Delete Confirmation -->
        <ConfirmDialog
            :open="showDeleteDialog"
            title="Delete Violation"
            message="Are you sure you want to delete this record? This action cannot be undone."
            confirm-label="Delete"
            variant="destructive"
            @update:open="showDeleteDialog = $event"
            @confirm="handleDeleteConfirm"
        />
    </AppLayout>
</template>
