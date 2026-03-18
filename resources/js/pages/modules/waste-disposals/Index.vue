<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import { Download, Eye, Pencil, Trash2 } from 'lucide-vue-next';
import { computed, h, nextTick, onMounted, ref } from 'vue';

import {
    update,
    destroy,
    exportMethod,
} from '@/actions/App/Http/Controllers/WasteDisposalController';

// Legacy route stub (listing route removed in Phase 25)
const wasteDisposalsIndex = () => ({ url: '/waste-disposals' });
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
import InputError from '@/components/InputError.vue';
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
import { Label } from '@/components/ui/label';
import { useTableFilters } from '@/composables/useTableFilters';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, FilterConfig, PaginationData } from '@/types';
import type {
    WasteDisposalData,
    WasteDisposalPageProps,
} from '@/types/waste-disposal';

const props = defineProps<WasteDisposalPageProps>();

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
    { title: 'Waste Disposal', href: wasteDisposalsIndex().url },
];

const tableFilters = useTableFilters(wasteDisposalsIndex().url, {
    date_from: props.filters.date_from ?? null,
    date_to: props.filters.date_to ?? null,
    barangay_id: props.filters.barangay_id ?? null,
    cleanup_status: props.filters.cleanup_status ?? null,
});

const filterConfigs: FilterConfig[] = [
    { key: 'date_from', type: 'date', label: 'From' },
    { key: 'date_to', type: 'date', label: 'To' },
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
    {
        key: 'cleanup_status',
        type: 'select',
        label: 'Cleanup Status',
        placeholder: 'All',
        options: [
            { label: 'Cleaned', value: 'cleaned' },
            { label: 'Pending', value: 'pending' },
        ],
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

    router.get(wasteDisposalsIndex().url, params, {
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

function formatDateTime(dateTimeString: string): string {
    const date = new Date(dateTimeString);
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const year = date.getFullYear();
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${month}/${day}/${year} ${hours}:${minutes}`;
}

function truncate(text: string | null, maxLength: number): string {
    if (!text) {
        return '-';
    }
    return text.length > maxLength
        ? text.substring(0, maxLength) + '...'
        : text;
}

const columns: ColumnDef<WasteDisposalData, unknown>[] = [
    {
        accessorKey: 'doc_number',
        header: 'Doc #',
        enableSorting: true,
    },
    {
        accessorKey: 'incident_date',
        header: 'Date',
        enableSorting: true,
        cell: ({ row }) => formatDate(row.original.incident_date),
    },
    {
        id: 'location',
        header: 'Location',
        enableSorting: false,
        cell: ({ row }) => row.original.location ?? '-',
    },
    {
        id: 'barangay_id',
        header: 'Barangay',
        enableSorting: true,
        cell: ({ row }) => row.original.barangay?.name ?? '-',
    },
    {
        id: 'action_taken',
        header: 'Action Taken',
        enableSorting: false,
        cell: ({ row }) => truncate(row.original.action_taken, 40),
    },
    {
        id: 'cleanup_at',
        header: 'Cleanup',
        enableSorting: true,
        cell: ({ row }) =>
            h(StatusBadge, {
                status: row.original.cleanup_at ? 'cleaned' : 'pending',
                label: row.original.cleanup_at ? 'Cleaned' : 'Pending',
            }),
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
                            title: 'Edit waste disposal',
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
                            title: 'Delete waste disposal',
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
    current_page: props.wasteDisposals.current_page,
    last_page: props.wasteDisposals.last_page,
    per_page: props.wasteDisposals.per_page,
    total: props.wasteDisposals.total,
    from: props.wasteDisposals.from ?? 0,
    to: props.wasteDisposals.to ?? 0,
}));

const exportUrl = computed(() => {
    const base = exportMethod().url;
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
const selectedRecord = ref<WasteDisposalData | null>(null);
const lightboxUrl = ref('');

function openDeleteDialog(record: WasteDisposalData): void {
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

function openViewModal(record: WasteDisposalData): void {
    selectedRecord.value = record;
    showViewModal.value = true;
}

function openEditModal(record: WasteDisposalData): void {
    selectedRecord.value = record;
    editForm.incident_date = record.incident_date;
    editForm.time = record.time ?? '';
    editForm.location = record.location ?? '';
    editForm.barangay_id = record.barangay_id.toString();
    editForm.operator_id = record.operator_id?.toString() ?? '';
    editForm.action_taken = record.action_taken ?? '';
    editForm.cenro_notes = record.cenro_notes ?? '';
    editForm.cleanup_at = record.cleanup_at
        ? record.cleanup_at.slice(0, 16)
        : '';
    editForm.notes = record.notes ?? '';
    editForm.photo_before = null;
    editForm.photo_after = null;

    showEditModal.value = true;
}

function openLightbox(url: string): void {
    lightboxUrl.value = url;
    showLightbox.value = true;
}

const editForm = useForm({
    incident_date: '',
    time: '',
    location: '',
    barangay_id: '',
    operator_id: '',
    action_taken: '',
    cenro_notes: '',
    cleanup_at: '',
    notes: '',
    photo_before: null as File | null,
    photo_after: null as File | null,
});

function submitEdit(): void {
    if (!selectedRecord.value) {
        return;
    }
    router.post(
        update(selectedRecord.value.id).url,
        {
            _method: 'put',
            incident_date: editForm.incident_date,
            time: editForm.time || null,
            location: editForm.location || null,
            barangay_id: editForm.barangay_id,
            operator_id: editForm.operator_id || null,
            action_taken: editForm.action_taken || null,
            cenro_notes: editForm.cenro_notes || null,
            cleanup_at: editForm.cleanup_at || null,
            notes: editForm.notes || null,
            photo_before: editForm.photo_before,
            photo_after: editForm.photo_after,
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
    field: 'photo_before' | 'photo_after',
): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    editForm[field] = file;
}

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

const sortOptions = [
    { id: 'doc_number', label: 'Doc #' },
    { id: 'incident_date', label: 'Date' },
    { id: 'barangay_id', label: 'Barangay' },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Waste Disposal" />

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
                :data="props.wasteDisposals.data"
                :sorting="sorting"
                :sort-options="sortOptions"
                @update:sorting="handleSortingChange"
            >
                <template #card="{ item }">
                    <div
                        class="cursor-pointer rounded-[10px] border bg-white p-4 transition-colors active:bg-muted/50"
                        @click="openViewModal(item as WasteDisposalData)"
                    >
                        <div class="flex items-start justify-between">
                            <div class="min-w-0 flex-1">
                                <p class="font-mono text-sm font-semibold">
                                    {{ (item as WasteDisposalData).doc_number }}
                                </p>
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    {{
                                        formatDate(
                                            (item as WasteDisposalData)
                                                .incident_date,
                                        )
                                    }}
                                </p>
                            </div>
                            <CardActionMenu
                                :can-edit="canEdit(item as WasteDisposalData)"
                                :can-delete="canDelete()"
                                @edit="openEditModal(item as WasteDisposalData)"
                                @delete="
                                    openDeleteDialog(item as WasteDisposalData)
                                "
                            />
                        </div>
                        <div
                            class="mt-2 space-y-1 text-sm text-muted-foreground"
                        >
                            <p>
                                {{
                                    (item as WasteDisposalData).location ?? '-'
                                }}
                            </p>
                            <p>
                                {{
                                    truncate(
                                        (item as WasteDisposalData)
                                            .action_taken,
                                        60,
                                    )
                                }}
                            </p>
                        </div>
                        <div class="mt-2">
                            <StatusBadge
                                :status="
                                    (item as WasteDisposalData).cleanup_at
                                        ? 'cleaned'
                                        : 'pending'
                                "
                                :label="
                                    (item as WasteDisposalData).cleanup_at
                                        ? 'Cleaned'
                                        : 'Pending'
                                "
                            />
                        </div>
                    </div>
                </template>
            </DataTable>

            <DataTablePagination
                :pagination="pagination"
                :base-url="wasteDisposalsIndex().url"
                :current-filters="tableFilters.filters"
            />
        </div>

        <!-- View Modal -->
        <Dialog v-model:open="showViewModal">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Waste Disposal Details</DialogTitle>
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
                                {{ formatDate(selectedRecord.incident_date) }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Time</span>
                            <p class="font-medium">
                                {{ selectedRecord.time ?? '-' }}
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
                        <div class="col-span-2">
                            <span class="text-muted-foreground"
                                >Action Taken</span
                            >
                            <p class="font-medium">
                                {{ selectedRecord.action_taken ?? '-' }}
                            </p>
                        </div>
                    </div>

                    <div v-if="selectedRecord.cenro_notes" class="text-sm">
                        <span class="text-muted-foreground">CENRO Notes</span>
                        <p class="font-medium">
                            {{ selectedRecord.cenro_notes }}
                        </p>
                    </div>

                    <div v-if="selectedRecord.notes" class="text-sm">
                        <span class="text-muted-foreground">Notes</span>
                        <p class="font-medium whitespace-pre-line">
                            {{ selectedRecord.notes }}
                        </p>
                    </div>

                    <div class="text-sm">
                        <span class="text-muted-foreground"
                            >Cleanup Status</span
                        >
                        <p class="font-medium">
                            <template v-if="selectedRecord.cleanup_at">
                                Cleaned at:
                                {{ formatDateTime(selectedRecord.cleanup_at) }}
                            </template>
                            <template v-else>
                                <StatusBadge status="pending" label="Pending" />
                            </template>
                        </p>
                    </div>

                    <div
                        v-if="
                            selectedRecord.photo_before_url ||
                            selectedRecord.photo_after_url
                        "
                        class="border-t pt-4 text-sm"
                    >
                        <span class="text-muted-foreground">Photos</span>
                        <div class="mt-2 flex flex-col gap-3 md:flex-row">
                            <div
                                v-if="selectedRecord.photo_before_url"
                                class="cursor-pointer"
                                @click="
                                    openLightbox(
                                        selectedRecord.photo_before_url!,
                                    )
                                "
                            >
                                <img
                                    :src="selectedRecord.photo_before_url!"
                                    alt="Before"
                                    class="size-[120px] rounded-lg border object-cover transition-opacity hover:opacity-80"
                                />
                                <p
                                    class="mt-1 text-center text-xs text-muted-foreground"
                                >
                                    Before
                                </p>
                            </div>
                            <div
                                v-if="selectedRecord.photo_after_url"
                                class="cursor-pointer"
                                @click="
                                    openLightbox(
                                        selectedRecord.photo_after_url!,
                                    )
                                "
                            >
                                <img
                                    :src="selectedRecord.photo_after_url!"
                                    alt="After"
                                    class="size-[120px] rounded-lg border object-cover transition-opacity hover:opacity-80"
                                />
                                <p
                                    class="mt-1 text-center text-xs text-muted-foreground"
                                >
                                    After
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
                    <DialogTitle>Edit Waste Disposal</DialogTitle>
                    <DialogDescription>
                        Update waste disposal details for
                        {{ selectedRecord?.doc_number }}.
                    </DialogDescription>
                </DialogHeader>
                <form
                    v-if="selectedRecord"
                    class="space-y-4"
                    @submit.prevent="submitEdit"
                >
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormDateInput
                            id="edit-date"
                            v-model="editForm.incident_date"
                            label="Date"
                            :error="editForm.errors.incident_date"
                            required
                        />
                        <FormTimeInput
                            id="edit-time"
                            v-model="editForm.time"
                            label="Time"
                            :error="editForm.errors.time"
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="edit-location"
                            v-model="editForm.location"
                            label="Location"
                            :error="editForm.errors.location"
                        />
                        <FormSelect
                            id="edit-barangay"
                            v-model="editForm.barangay_id"
                            label="Barangay"
                            :error="editForm.errors.barangay_id"
                            required
                            :options="barangayOptions"
                            placeholder="Select barangay..."
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormSelect
                            id="edit-operator"
                            v-model="editForm.operator_id"
                            label="Operator"
                            :error="editForm.errors.operator_id"
                            :options="operatorOptions"
                            placeholder="Select operator..."
                        />
                    </div>

                    <FormTextarea
                        id="edit-action-taken"
                        v-model="editForm.action_taken"
                        label="Action Taken"
                        :error="editForm.errors.action_taken"
                    />

                    <FormTextarea
                        id="edit-cenro-notes"
                        v-model="editForm.cenro_notes"
                        label="CENRO Notes"
                        :error="editForm.errors.cenro_notes"
                    />

                    <div>
                        <Label for="edit-cleanup-at">Cleanup At</Label>
                        <input
                            id="edit-cleanup-at"
                            v-model="editForm.cleanup_at"
                            type="datetime-local"
                            class="mt-1 block w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm focus:border-ring focus:ring-1 focus:ring-ring"
                        />
                        <InputError
                            :message="editForm.errors.cleanup_at"
                            class="mt-1"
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
                        <div class="flex flex-col gap-3 md:flex-row">
                            <div
                                v-if="selectedRecord.photo_before_url"
                                class="text-center"
                            >
                                <img
                                    :src="selectedRecord.photo_before_url"
                                    alt="Before Photo"
                                    class="size-[100px] rounded-lg border object-cover"
                                />
                                <p class="mt-1 text-xs text-muted-foreground">
                                    Before
                                </p>
                            </div>
                            <div
                                v-if="selectedRecord.photo_after_url"
                                class="text-center"
                            >
                                <img
                                    :src="selectedRecord.photo_after_url"
                                    alt="After Photo"
                                    class="size-[100px] rounded-lg border object-cover"
                                />
                                <p class="mt-1 text-xs text-muted-foreground">
                                    After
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
                                    Before Photo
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
                            <div>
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
            title="Delete Waste Disposal"
            message="Are you sure you want to delete this record? This action cannot be undone."
            confirm-label="Delete"
            variant="destructive"
            @update:open="showDeleteDialog = $event"
            @confirm="handleDeleteConfirm"
        />
    </AppLayout>
</template>
