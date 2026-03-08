<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

import {
    index as operatorsIndex,
    store,
    update,
    destroy,
} from '@/actions/App/Http/Controllers/Admin/OperatorController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import DataTablePagination from '@/components/DataTablePagination.vue';
import FilterBar from '@/components/FilterBar.vue';
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';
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
import type { AdminOperator } from '@/types/admin';

interface OperatorPageProps {
    operators: {
        data: AdminOperator[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: {
        search?: string;
        team?: string;
        shift?: string;
    };
    shifts: string[];
    teams: string[];
}

const props = defineProps<OperatorPageProps>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Operator Management', href: operatorsIndex().url },
];

const tableFilters = useTableFilters(operatorsIndex().url, {
    search: props.filters.search ?? null,
    team: props.filters.team ?? null,
    shift: props.filters.shift ?? null,
});

const filterConfigs = computed<FilterConfig[]>(() => [
    { key: 'search', type: 'search', label: 'Search', placeholder: 'Search by name...' },
    {
        key: 'team',
        type: 'select',
        label: 'Team',
        placeholder: 'All Teams',
        options: props.teams.map((t) => ({ value: t, label: t })),
    },
    {
        key: 'shift',
        type: 'select',
        label: 'Shift',
        placeholder: 'All Shifts',
        options: props.shifts.map((s) => ({ value: s, label: s })),
    },
]);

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

    router.get(operatorsIndex().url, params, {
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

const columns: ColumnDef<AdminOperator, unknown>[] = [
    {
        accessorKey: 'name',
        header: 'Name',
        enableSorting: true,
    },
    {
        accessorKey: 'badge_number',
        header: 'Badge #',
        enableSorting: true,
    },
    {
        accessorKey: 'team',
        header: 'Team',
        enableSorting: true,
    },
    {
        id: 'shift',
        header: 'Shift',
        enableSorting: false,
        cell: ({ row }) => row.original.shift,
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
            const operator = row.original;
            return h('div', { class: 'flex items-center gap-1' }, [
                h(
                    'button',
                    {
                        class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                        title: 'Edit operator',
                        onClick: () => openEditModal(operator),
                    },
                    h(Pencil, { class: 'size-4' }),
                ),
                h(
                    'button',
                    {
                        class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-red-100 hover:text-red-600',
                        title: 'Delete operator',
                        onClick: () => openDeleteDialog(operator),
                    },
                    h(Trash2, { class: 'size-4' }),
                ),
            ]);
        },
    },
];

const pagination = computed<PaginationData>(() => ({
    current_page: props.operators.current_page,
    last_page: props.operators.last_page,
    per_page: props.operators.per_page,
    total: props.operators.total,
    from: props.operators.from ?? 0,
    to: props.operators.to ?? 0,
}));

const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteDialog = ref(false);
const selectedOperator = ref<AdminOperator | null>(null);

const createForm = useForm({
    name: '',
    badge_number: '',
    team: '',
    shift: '',
});

const editForm = useForm({
    name: '',
    badge_number: '',
    team: '',
    shift: '',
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

function openEditModal(operator: AdminOperator): void {
    selectedOperator.value = operator;
    editForm.name = operator.name;
    editForm.badge_number = operator.badge_number;
    editForm.team = operator.team;
    editForm.shift = operator.shift;
    editForm.is_active = operator.is_active;
    editForm.clearErrors();
    showEditModal.value = true;
}

function submitEdit(): void {
    if (!selectedOperator.value) {
        return;
    }
    editForm.put(update(selectedOperator.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
}

function openDeleteDialog(operator: AdminOperator): void {
    selectedOperator.value = operator;
    showDeleteDialog.value = true;
}

function handleDelete(): void {
    if (!selectedOperator.value) {
        return;
    }
    router.delete(destroy(selectedOperator.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteDialog.value = false;
        },
    });
}

const shiftOptions = computed(() =>
    props.shifts.map((s) => ({ value: s, label: s })),
);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Operator Management" />

        <template #actions>
            <Button size="sm" @click="openCreateModal">
                <Plus class="mr-1.5 size-4" />
                Create Operator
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
                :data="props.operators.data"
                :sorting="sorting"
                @update:sorting="handleSortingChange"
            />

            <DataTablePagination
                :pagination="pagination"
                :base-url="operatorsIndex().url"
                :current-filters="tableFilters.filters"
            />
        </div>

        <!-- Create Modal -->
        <Dialog v-model:open="showCreateModal">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Create Operator</DialogTitle>
                    <DialogDescription>
                        Add a new operator to the system.
                    </DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitCreate">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="create-name"
                            v-model="createForm.name"
                            label="Name"
                            :error="createForm.errors.name"
                            required
                        />
                        <FormField
                            id="create-badge-number"
                            v-model="createForm.badge_number"
                            label="Badge Number"
                            :error="createForm.errors.badge_number"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="create-team"
                            v-model="createForm.team"
                            label="Team"
                            :error="createForm.errors.team"
                            required
                        />
                        <FormSelect
                            id="create-shift"
                            v-model="createForm.shift"
                            label="Shift"
                            :error="createForm.errors.shift"
                            required
                            :options="shiftOptions"
                            placeholder="Select shift..."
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
                            Create Operator
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Modal -->
        <Dialog v-model:open="showEditModal">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Edit Operator</DialogTitle>
                    <DialogDescription>
                        Update operator details for {{ selectedOperator?.name }}.
                    </DialogDescription>
                </DialogHeader>
                <form
                    v-if="selectedOperator"
                    class="space-y-4"
                    @submit.prevent="submitEdit"
                >
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="edit-name"
                            v-model="editForm.name"
                            label="Name"
                            :error="editForm.errors.name"
                            required
                        />
                        <FormField
                            id="edit-badge-number"
                            v-model="editForm.badge_number"
                            label="Badge Number"
                            :error="editForm.errors.badge_number"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="edit-team"
                            v-model="editForm.team"
                            label="Team"
                            :error="editForm.errors.team"
                            required
                        />
                        <FormSelect
                            id="edit-shift"
                            v-model="editForm.shift"
                            label="Shift"
                            :error="editForm.errors.shift"
                            required
                            :options="shiftOptions"
                            placeholder="Select shift..."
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
            title="Delete Operator"
            message="Are you sure you want to delete this operator? This action can be undone by a database administrator."
            confirm-label="Delete Operator"
            variant="destructive"
            @update:open="showDeleteDialog = $event"
            @confirm="handleDelete"
        />
    </AppLayout>
</template>
