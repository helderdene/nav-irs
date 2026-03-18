<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import { Download, Eye, Pencil, Trash2 } from 'lucide-vue-next';
import { computed, h, nextTick, onMounted, ref } from 'vue';

import {
    update,
    destroy,
    exportMethod as exportApprehensions,
} from '@/actions/App/Http/Controllers/ApprehensionController';

// Legacy route stub (listing route removed in Phase 25)
const apprehensionsIndex = () => ({ url: '/apprehensions' });
import CardActionMenu from '@/components/CardActionMenu.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import DataTablePagination from '@/components/DataTablePagination.vue';
import FilterBar from '@/components/FilterBar.vue';
import FormDateInput from '@/components/FormDateInput.vue';
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';
import FormTextarea from '@/components/FormTextarea.vue';
import FormTimeInput from '@/components/FormTimeInput.vue';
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
import type { BreadcrumbItem, FilterConfig, PaginationData } from '@/types';
import type {
    ApprehensionData,
    ApprehensionPageProps,
} from '@/types/apprehension';

const props = defineProps<ApprehensionPageProps>();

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
    { title: 'Formal Apprehensions', href: apprehensionsIndex().url },
];

const tableFilters = useTableFilters(apprehensionsIndex().url, {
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

    Object.entries(tableFilters.filters).forEach(([k, v]) => {
        if (v) {
            params[k] = v;
        }
    });

    if (sort) {
        params.sort = sort.id;
        params.direction = sort.desc ? 'desc' : 'asc';
    }

    router.get(apprehensionsIndex().url, params, {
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

const columns: ColumnDef<ApprehensionData, unknown>[] = [
    {
        accessorKey: 'doc_number',
        header: 'Doc #',
        enableSorting: true,
    },
    {
        accessorKey: 'apprehension_date',
        header: 'Date',
        enableSorting: true,
        cell: ({ row }) => formatDate(row.original.apprehension_date),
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
        id: 'ctpmo_name',
        header: 'CTPMO Officer',
        enableSorting: false,
        cell: ({ row }) => row.original.ctpmo_name ?? '-',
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
            const record = row.original;
            const buttons = [
                h(
                    'button',
                    {
                        class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                        title: 'View details',
                        onClick: () => openViewModal(record),
                    },
                    h(Eye, { class: 'size-4' }),
                ),
            ];
            if (canEdit(record)) {
                buttons.push(
                    h(
                        'button',
                        {
                            class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                            title: 'Edit apprehension',
                            onClick: () => openEditModal(record),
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
                            title: 'Delete apprehension',
                            onClick: () => openDeleteDialog(record),
                        },
                        h(Trash2, { class: 'size-4' }),
                    ),
                );
            }
            return h('div', { class: 'flex items-center gap-1' }, buttons);
        },
    },
];

const pagination = computed<PaginationData>(() => ({
    current_page: props.apprehensions.current_page,
    last_page: props.apprehensions.last_page,
    per_page: props.apprehensions.per_page,
    total: props.apprehensions.total,
    from: props.apprehensions.from ?? 0,
    to: props.apprehensions.to ?? 0,
}));

const exportUrl = computed(() => {
    const base = exportApprehensions().url;
    const params = new URLSearchParams();
    Object.entries(tableFilters.filters).forEach(([k, v]) => {
        if (v) {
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
const selectedRecord = ref<ApprehensionData | null>(null);
const lightboxUrl = ref('');

function openDeleteDialog(record: ApprehensionData): void {
    selectedRecord.value = record;
    showDeleteDialog.value = true;
}

function handleDeleteConfirm(): void {
    if (!selectedRecord.value) {
        return;
    }
    router.delete(destroy(selectedRecord.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteDialog.value = false;
        },
    });
}

function openViewModal(record: ApprehensionData): void {
    selectedRecord.value = record;
    showViewModal.value = true;
}

function openEditModal(record: ApprehensionData): void {
    selectedRecord.value = record;
    editForm.violation_type = record.violation_type;
    editForm.vehicle_type = record.vehicle_type ?? '';
    editForm.plate_number = record.plate_number ?? '';
    editForm.ctpmo_name = record.ctpmo_name ?? '';
    editForm.ovr_number = record.ovr_number ?? '';
    editForm.apprehension_date = record.apprehension_date;
    editForm.time = record.time ?? '';
    editForm.location = record.location ?? '';
    editForm.barangay_id = record.barangay_id.toString();
    editForm.operator_id = record.operator_id?.toString() ?? '';
    editForm.notes = record.notes ?? '';
    editForm.apprehension_photo = null;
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
    ctpmo_name: '',
    ovr_number: '',
    apprehension_date: '',
    time: '',
    location: '',
    barangay_id: '',
    operator_id: '',
    notes: '',
    apprehension_photo: null as File | null,
    ovr_photo: null as File | null,
});

function submitEdit(): void {
    if (!selectedRecord.value) {
        return;
    }
    router.post(
        update(selectedRecord.value.id).url,
        {
            _method: 'put',
            violation_type: editForm.violation_type,
            vehicle_type: editForm.vehicle_type || null,
            plate_number: editForm.plate_number || null,
            ctpmo_name: editForm.ctpmo_name || null,
            ovr_number: editForm.ovr_number || null,
            apprehension_date: editForm.apprehension_date,
            time: editForm.time || null,
            location: editForm.location || null,
            barangay_id: editForm.barangay_id,
            operator_id: editForm.operator_id || null,
            notes: editForm.notes || null,
            apprehension_photo: editForm.apprehension_photo,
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
    field: 'apprehension_photo' | 'ovr_photo',
): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    editForm[field] = file;
}

const viewPhotos = computed(() => {
    if (!selectedRecord.value) {
        return [];
    }
    const r = selectedRecord.value;
    return [
        { label: 'Scene Photo', url: r.scene_photo_url },
        { label: 'OVR Photo', url: r.ovr_photo_url },
    ].filter((p) => p.url);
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

const sortOptions = [
    { id: 'doc_number', label: 'Doc #' },
    { id: 'apprehension_date', label: 'Date' },
    { id: 'violation_type', label: 'Violation Type' },
    { id: 'plate_number', label: 'Plate #' },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Formal Apprehensions" />

        <template #actions>
            <Button variant="outline" size="sm" @click="handleExport">
                <Download class="mr-1.5 size-4" />
                Export
            </Button>
        </template>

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
                :data="props.apprehensions.data"
                :sorting="sorting"
                :sort-options="sortOptions"
                @update:sorting="handleSortingChange"
            >
                <template #card="{ item }">
                    <div
                        class="cursor-pointer rounded-[10px] border bg-white p-4 transition-colors active:bg-muted/50"
                        @click="openViewModal(item as ApprehensionData)"
                    >
                        <div class="flex items-start justify-between">
                            <div class="min-w-0 flex-1">
                                <p class="font-mono text-sm font-semibold">
                                    {{ (item as ApprehensionData).doc_number }}
                                </p>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    {{
                                        formatDate(
                                            (item as ApprehensionData)
                                                .apprehension_date,
                                        )
                                    }}
                                </p>
                            </div>
                            <CardActionMenu
                                :can-edit="canEdit(item as ApprehensionData)"
                                :can-delete="canDelete()"
                                @edit="openEditModal(item as ApprehensionData)"
                                @delete="
                                    openDeleteDialog(item as ApprehensionData)
                                "
                            />
                        </div>
                        <div
                            class="mt-2 space-y-1 text-sm text-muted-foreground"
                        >
                            <p>
                                {{ (item as ApprehensionData).violation_type }}
                            </p>
                            <p>
                                {{
                                    (item as ApprehensionData).plate_number ??
                                    '-'
                                }}
                            </p>
                            <p
                                v-if="(item as ApprehensionData).ovr_number"
                                class="font-mono"
                            >
                                {{ (item as ApprehensionData).ovr_number }}
                            </p>
                        </div>
                    </div>
                </template>
            </DataTable>

            <DataTablePagination
                :pagination="pagination"
                :base-url="apprehensionsIndex().url"
                :current-filters="tableFilters.filters"
            />
        </div>

        <!-- View Modal -->
        <Dialog v-model:open="showViewModal">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Apprehension Details</DialogTitle>
                    <DialogDescription>
                        {{ selectedRecord?.doc_number }}
                    </DialogDescription>
                </DialogHeader>
                <div v-if="selectedRecord" class="space-y-4">
                    <div class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        <div>
                            <span class="text-muted-foreground">Doc #</span>
                            <p class="font-medium">
                                {{ selectedRecord.doc_number }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Date</span>
                            <p class="font-medium">
                                {{
                                    formatDate(selectedRecord.apprehension_date)
                                }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Time</span>
                            <p class="font-medium">
                                {{ selectedRecord.time ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground"
                                >Violation Type</span
                            >
                            <p class="font-medium">
                                {{ selectedRecord.violation_type }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground"
                                >Vehicle Type</span
                            >
                            <p class="font-medium">
                                {{ selectedRecord.vehicle_type ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Plate #</span>
                            <p class="font-medium">
                                {{ selectedRecord.plate_number ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Location</span>
                            <p class="font-medium">
                                {{ selectedRecord.location ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Barangay</span>
                            <p class="font-medium">
                                {{ selectedRecord.barangay?.name ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Operator</span>
                            <p class="font-medium">
                                {{ selectedRecord.operator?.name ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground"
                                >CTPMO Officer</span
                            >
                            <p class="font-medium">
                                {{ selectedRecord.ctpmo_name ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">OVR #</span>
                            <p class="font-medium">
                                {{ selectedRecord.ovr_number ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <div v-if="selectedRecord.notes" class="text-sm">
                        <span class="text-muted-foreground">Notes</span>
                        <p class="font-medium whitespace-pre-line">
                            {{ selectedRecord.notes }}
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
                            v-if="canEdit(selectedRecord!)"
                            size="sm"
                            variant="outline"
                            @click="
                                showViewModal = false;
                                openEditModal(selectedRecord!);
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
                    <DialogTitle>Edit Apprehension</DialogTitle>
                    <DialogDescription>
                        Update apprehension details for
                        {{ selectedRecord?.doc_number }}.
                    </DialogDescription>
                </DialogHeader>
                <form
                    v-if="selectedRecord"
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
                            id="edit-ctpmo-name"
                            v-model="editForm.ctpmo_name"
                            label="CTPMO Officer"
                            :error="editForm.errors.ctpmo_name"
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="edit-ovr-number"
                            v-model="editForm.ovr_number"
                            label="OVR #"
                            :error="editForm.errors.ovr_number"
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
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormDateInput
                            id="edit-date"
                            v-model="editForm.apprehension_date"
                            label="Date"
                            :error="editForm.errors.apprehension_date"
                            required
                        />
                        <FormTimeInput
                            id="edit-time"
                            v-model="editForm.time"
                            label="Time"
                            :error="editForm.errors.time"
                        />
                    </div>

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
                                v-if="selectedRecord.scene_photo_url"
                                class="text-center"
                            >
                                <img
                                    :src="selectedRecord.scene_photo_url"
                                    alt="Scene Photo"
                                    class="size-[100px] rounded-lg border object-cover"
                                />
                                <p class="mt-1 text-xs text-muted-foreground">
                                    Scene
                                </p>
                            </div>
                            <div
                                v-if="selectedRecord.ovr_photo_url"
                                class="text-center"
                            >
                                <img
                                    :src="selectedRecord.ovr_photo_url"
                                    alt="OVR Photo"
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
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label
                                    class="mb-1 block text-sm text-muted-foreground"
                                >
                                    Scene Photo
                                </label>
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="w-full text-sm"
                                    @change="
                                        handlePhotoChange(
                                            $event,
                                            'apprehension_photo',
                                        )
                                    "
                                />
                            </div>
                            <div>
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
            title="Delete Apprehension"
            message="Are you sure you want to delete this record? This action cannot be undone."
            confirm-label="Delete"
            variant="destructive"
            @update:open="showDeleteDialog = $event"
            @confirm="handleDeleteConfirm"
        />
    </AppLayout>
</template>
