<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import { Pencil, Plus } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

import {
    index as departmentsIndex,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/DepartmentController';
import DataTable from '@/components/DataTable.vue';
import DataTablePagination from '@/components/DataTablePagination.vue';
import FilterBar from '@/components/FilterBar.vue';
import FormField from '@/components/FormField.vue';
import InputError from '@/components/InputError.vue';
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
import { Textarea } from '@/components/ui/textarea';
import { useTableFilters } from '@/composables/useTableFilters';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, FilterConfig, PaginationData } from '@/types';
import type { AdminDepartment } from '@/types/admin';

interface DepartmentPageProps {
    departments: {
        data: AdminDepartment[];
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
    };
}

const props = defineProps<DepartmentPageProps>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Department Management', href: departmentsIndex().url },
];

const tableFilters = useTableFilters(departmentsIndex().url, {
    search: props.filters.search ?? null,
    status: props.filters.status ?? null,
});

const filterConfigs: FilterConfig[] = [
    { key: 'search', type: 'search', label: 'Search', placeholder: 'Search by name or abbreviation...' },
    {
        key: 'status',
        type: 'select',
        label: 'Status',
        placeholder: 'All',
        options: [
            { value: 'active', label: 'Active' },
            { value: 'inactive', label: 'Inactive' },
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

    router.get(departmentsIndex().url, params, {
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

const columns: ColumnDef<AdminDepartment, unknown>[] = [
    {
        accessorKey: 'name',
        header: 'Name',
        enableSorting: true,
    },
    {
        accessorKey: 'abbreviation',
        header: 'Abbreviation',
        enableSorting: true,
    },
    {
        accessorKey: 'head_name',
        header: 'Department Head',
        enableSorting: false,
        cell: ({ row }) => row.original.head_name ?? '-',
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
            const department = row.original;
            return h('div', { class: 'flex items-center gap-1' }, [
                h(
                    'button',
                    {
                        class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                        title: 'Edit department',
                        onClick: () => openEditModal(department),
                    },
                    h(Pencil, { class: 'size-4' }),
                ),
            ]);
        },
    },
];

const pagination = computed<PaginationData>(() => ({
    current_page: props.departments.current_page,
    last_page: props.departments.last_page,
    per_page: props.departments.per_page,
    total: props.departments.total,
    from: props.departments.from ?? 0,
    to: props.departments.to ?? 0,
}));

const showCreateModal = ref(false);
const showEditModal = ref(false);
const selectedDepartment = ref<AdminDepartment | null>(null);

const createForm = useForm({
    name: '',
    abbreviation: '',
    phone: '',
    head_name: '',
    description: '',
});

const editForm = useForm({
    name: '',
    abbreviation: '',
    phone: '',
    head_name: '',
    description: '',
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

function openEditModal(department: AdminDepartment): void {
    selectedDepartment.value = department;
    editForm.name = department.name;
    editForm.abbreviation = department.abbreviation;
    editForm.phone = department.phone ?? '';
    editForm.head_name = department.head_name ?? '';
    editForm.description = department.description ?? '';
    editForm.is_active = department.is_active;
    editForm.clearErrors();
    showEditModal.value = true;
}

function submitEdit(): void {
    if (!selectedDepartment.value) {
        return;
    }
    editForm.put(update(selectedDepartment.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Department Management" />

        <template #actions>
            <Button size="sm" @click="openCreateModal">
                <Plus class="mr-1.5 size-4" />
                Add Department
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
                :data="props.departments.data"
                :sorting="sorting"
                @update:sorting="handleSortingChange"
            />

            <DataTablePagination
                :pagination="pagination"
                :base-url="departmentsIndex().url"
                :current-filters="tableFilters.filters"
            />
        </div>

        <!-- Create Modal -->
        <Dialog v-model:open="showCreateModal">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Create Department</DialogTitle>
                    <DialogDescription>
                        Add a new department to the system.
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
                    <FormField
                        id="create-abbreviation"
                        v-model="createForm.abbreviation"
                        label="Abbreviation"
                        :error="createForm.errors.abbreviation"
                        required
                        @input="createForm.abbreviation = ($event.target as HTMLInputElement).value.toUpperCase()"
                    />
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="create-phone"
                            v-model="createForm.phone"
                            label="Phone"
                            :error="createForm.errors.phone"
                        />
                        <FormField
                            id="create-head-name"
                            v-model="createForm.head_name"
                            label="Department Head"
                            :error="createForm.errors.head_name"
                        />
                    </div>
                    <div>
                        <Label for="create-description">Description</Label>
                        <Textarea
                            id="create-description"
                            v-model="createForm.description"
                            class="mt-1"
                            :rows="3"
                        />
                        <InputError :message="createForm.errors.description" class="mt-1" />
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
                            Create Department
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Modal -->
        <Dialog v-model:open="showEditModal">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Edit Department</DialogTitle>
                    <DialogDescription>
                        Update department details for {{ selectedDepartment?.name }}.
                    </DialogDescription>
                </DialogHeader>
                <form
                    v-if="selectedDepartment"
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
                    <FormField
                        id="edit-abbreviation"
                        v-model="editForm.abbreviation"
                        label="Abbreviation"
                        :error="editForm.errors.abbreviation"
                        required
                        @input="editForm.abbreviation = ($event.target as HTMLInputElement).value.toUpperCase()"
                    />
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="edit-phone"
                            v-model="editForm.phone"
                            label="Phone"
                            :error="editForm.errors.phone"
                        />
                        <FormField
                            id="edit-head-name"
                            v-model="editForm.head_name"
                            label="Department Head"
                            :error="editForm.errors.head_name"
                        />
                    </div>
                    <div>
                        <Label for="edit-description">Description</Label>
                        <Textarea
                            id="edit-description"
                            v-model="editForm.description"
                            class="mt-1"
                            :rows="3"
                        />
                        <InputError :message="editForm.errors.description" class="mt-1" />
                    </div>
                    <div class="flex items-center gap-2">
                        <Checkbox
                            id="edit-is-active"
                            v-model="editForm.is_active"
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
    </AppLayout>
</template>
