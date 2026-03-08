<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

import {
    index as barangaysIndex,
    store,
    update,
    destroy,
} from '@/actions/App/Http/Controllers/Admin/BarangayController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import DataTablePagination from '@/components/DataTablePagination.vue';
import FilterBar from '@/components/FilterBar.vue';
import FormField from '@/components/FormField.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import type { AdminBarangay } from '@/types/admin';

interface BarangayPageProps {
    barangays: {
        data: AdminBarangay[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: {
        search?: string;
    };
    zones: string[];
}

const props = defineProps<BarangayPageProps>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Barangay Management', href: barangaysIndex().url },
];

const tableFilters = useTableFilters(barangaysIndex().url, {
    search: props.filters.search ?? null,
});

const filterConfigs: FilterConfig[] = [
    { key: 'search', type: 'search', label: 'Search', placeholder: 'Search by name...' },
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

    router.get(barangaysIndex().url, params, {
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

const columns: ColumnDef<AdminBarangay, unknown>[] = [
    {
        accessorKey: 'name',
        header: 'Name',
        enableSorting: true,
    },
    {
        accessorKey: 'captain_name',
        header: 'Captain',
        enableSorting: true,
        cell: ({ row }) => row.original.captain_name ?? '-',
    },
    {
        accessorKey: 'zone',
        header: 'Zone',
        enableSorting: true,
        cell: ({ row }) => row.original.zone ?? '-',
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        enableSorting: true,
        cell: ({ row }) =>
            h(StatusBadge, {
                status: row.original.is_active ? 'active' : 'inactive',
            }),
    },
    {
        accessorKey: 'created_at',
        header: 'Created At',
        enableSorting: true,
        cell: ({ row }) => formatDate(row.original.created_at),
    },
    {
        id: 'actions',
        header: 'Actions',
        enableSorting: false,
        cell: ({ row }) => {
            const barangay = row.original;
            return h('div', { class: 'flex items-center gap-1' }, [
                h(
                    'button',
                    {
                        class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                        title: 'Edit barangay',
                        onClick: () => openEditModal(barangay),
                    },
                    h(Pencil, { class: 'size-4' }),
                ),
                h(
                    'button',
                    {
                        class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-red-100 hover:text-red-600',
                        title: 'Delete barangay',
                        onClick: () => openDeleteDialog(barangay),
                    },
                    h(Trash2, { class: 'size-4' }),
                ),
            ]);
        },
    },
];

const pagination = computed<PaginationData>(() => ({
    current_page: props.barangays.current_page,
    last_page: props.barangays.last_page,
    per_page: props.barangays.per_page,
    total: props.barangays.total,
    from: props.barangays.from ?? 0,
    to: props.barangays.to ?? 0,
}));

const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteDialog = ref(false);
const selectedBarangay = ref<AdminBarangay | null>(null);

const createForm = useForm({
    name: '',
    captain_name: '',
    zone: '',
});

const editForm = useForm({
    name: '',
    captain_name: '',
    zone: '',
    is_active: true,
});

function openCreateModal(): void {
    createForm.reset();
    createForm.clearErrors();
    showCreateModal.value = true;
}

function submitCreate(): void {
    createForm.post(store().url, {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
}

function openEditModal(barangay: AdminBarangay): void {
    selectedBarangay.value = barangay;
    editForm.name = barangay.name;
    editForm.captain_name = barangay.captain_name ?? '';
    editForm.zone = barangay.zone ?? '';
    editForm.is_active = barangay.is_active;
    editForm.clearErrors();
    showEditModal.value = true;
}

function submitEdit(): void {
    if (!selectedBarangay.value) {
        return;
    }
    editForm.put(update(selectedBarangay.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
}

function openDeleteDialog(barangay: AdminBarangay): void {
    selectedBarangay.value = barangay;
    showDeleteDialog.value = true;
}

function handleDelete(): void {
    if (!selectedBarangay.value) {
        return;
    }
    router.delete(destroy(selectedBarangay.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteDialog.value = false;
        },
    });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Barangay Management" />

        <template #actions>
            <Button size="sm" @click="openCreateModal">
                <Plus class="mr-1.5 size-4" />
                Create Barangay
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
                :data="props.barangays.data"
                :sorting="sorting"
                @update:sorting="handleSortingChange"
            />

            <DataTablePagination
                :pagination="pagination"
                :base-url="barangaysIndex().url"
                :current-filters="tableFilters.filters"
            />
        </div>

        <!-- Create Modal -->
        <Dialog v-model:open="showCreateModal">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Create Barangay</DialogTitle>
                    <DialogDescription>
                        Add a new barangay to the system.
                    </DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitCreate">
                    <FormField
                        id="create-name"
                        v-model="createForm.name"
                        label="Name"
                        :error="createForm.errors.name"
                        required
                    />
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="create-captain-name"
                            v-model="createForm.captain_name"
                            label="Captain Name"
                            :error="createForm.errors.captain_name"
                        />
                        <FormField
                            id="create-zone"
                            v-model="createForm.zone"
                            label="Zone"
                            :error="createForm.errors.zone"
                        />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="showCreateModal = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="createForm.processing">
                            Create Barangay
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Modal -->
        <Dialog v-model:open="showEditModal">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Edit Barangay</DialogTitle>
                    <DialogDescription>
                        Update barangay details for {{ selectedBarangay?.name }}.
                    </DialogDescription>
                </DialogHeader>
                <form
                    v-if="selectedBarangay"
                    class="space-y-4"
                    @submit.prevent="submitEdit"
                >
                    <FormField
                        id="edit-name"
                        v-model="editForm.name"
                        label="Name"
                        :error="editForm.errors.name"
                        required
                    />
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="edit-captain-name"
                            v-model="editForm.captain_name"
                            label="Captain Name"
                            :error="editForm.errors.captain_name"
                        />
                        <FormField
                            id="edit-zone"
                            v-model="editForm.zone"
                            label="Zone"
                            :error="editForm.errors.zone"
                        />
                    </div>
                    <div class="flex items-center gap-2">
                        <Checkbox
                            id="edit-is-active"
                            :checked="editForm.is_active"
                            @update:checked="editForm.is_active = !!$event"
                        />
                        <Label for="edit-is-active">Active</Label>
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

        <!-- Delete Confirmation -->
        <ConfirmDialog
            :open="showDeleteDialog"
            title="Delete Barangay"
            message="Are you sure you want to delete this barangay? This action can be undone by a database administrator."
            confirm-label="Delete Barangay"
            variant="destructive"
            @update:open="showDeleteDialog = $event"
            @confirm="handleDelete"
        />
    </AppLayout>
</template>
