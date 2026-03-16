<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

import {
    index as usersIndex,
    store,
    update,
    destroy,
} from '@/actions/App/Http/Controllers/Admin/UserController';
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
import type { AdminUser } from '@/types/admin';

interface UserPageProps {
    users: {
        data: AdminUser[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    filters: {
        search?: string;
        role?: string;
    };
    roles: string[];
    operators: { id: number; name: string }[];
    departments: { id: number; name: string }[];
}

const props = defineProps<UserPageProps>();

const page = usePage();
const authUserId = computed(() => (page.props.auth as { user: { id: number } }).user.id);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'User Management', href: usersIndex().url },
];

const tableFilters = useTableFilters(usersIndex().url, {
    search: props.filters.search ?? null,
    role: props.filters.role ?? null,
});

const filterConfigs: FilterConfig[] = [
    { key: 'search', type: 'search', label: 'Search', placeholder: 'Search by name or username...' },
    {
        key: 'role',
        type: 'select',
        label: 'Role',
        placeholder: 'All Roles',
        options: props.roles.map((r) => ({ value: r, label: r.charAt(0).toUpperCase() + r.slice(1) })),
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

    router.get(usersIndex().url, params, {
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

const columns: ColumnDef<AdminUser, unknown>[] = [
    {
        accessorKey: 'name',
        header: 'Name',
        enableSorting: true,
    },
    {
        accessorKey: 'username',
        header: 'Username',
        enableSorting: true,
    },
    {
        id: 'role',
        header: 'Role',
        enableSorting: false,
        cell: ({ row }) => {
            const roleName = row.original.roles[0]?.name ?? '-';
            return roleName.charAt(0).toUpperCase() + roleName.slice(1);
        },
    },
    {
        id: 'operator',
        header: 'Operator',
        enableSorting: false,
        cell: ({ row }) => row.original.operator?.name ?? '--',
    },
    {
        id: 'department',
        header: 'Department',
        enableSorting: false,
        cell: ({ row }) => row.original.department?.name ?? '--',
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
            const user = row.original;
            const buttons = [];

            buttons.push(
                h(
                    'button',
                    {
                        class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                        title: 'Edit user',
                        onClick: () => openEditModal(user),
                    },
                    h(Pencil, { class: 'size-4' }),
                ),
            );

            if (user.id !== authUserId.value) {
                buttons.push(
                    h(
                        'button',
                        {
                            class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-red-100 hover:text-red-600',
                            title: 'Delete user',
                            onClick: () => openDeleteDialog(user),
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
    current_page: props.users.current_page,
    last_page: props.users.last_page,
    per_page: props.users.per_page,
    total: props.users.total,
    from: props.users.from ?? 0,
    to: props.users.to ?? 0,
}));

const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteDialog = ref(false);
const selectedUser = ref<AdminUser | null>(null);

const createForm = useForm({
    name: '',
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: '',
    operator_id: '',
    department_id: '',
});

const editForm = useForm({
    name: '',
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: '',
    operator_id: '',
    department_id: '',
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

function openEditModal(user: AdminUser): void {
    selectedUser.value = user;
    editForm.name = user.name;
    editForm.username = user.username;
    editForm.email = user.email;
    editForm.password = '';
    editForm.password_confirmation = '';
    editForm.role = user.roles[0]?.name ?? '';
    editForm.operator_id = user.operator_id?.toString() ?? '';
    editForm.department_id = user.department_id?.toString() ?? '';
    editForm.is_active = user.is_active;
    editForm.clearErrors();
    showEditModal.value = true;
}

function submitEdit(): void {
    if (!selectedUser.value) {
        return;
    }
    editForm.put(update(selectedUser.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
}

function openDeleteDialog(user: AdminUser): void {
    selectedUser.value = user;
    showDeleteDialog.value = true;
}

function handleDelete(): void {
    if (!selectedUser.value) {
        return;
    }
    router.delete(destroy(selectedUser.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteDialog.value = false;
        },
    });
}

const roleOptions = computed(() =>
    props.roles.map((r) => ({
        value: r,
        label: r.charAt(0).toUpperCase() + r.slice(1),
    })),
);

const operatorOptions = computed(() =>
    props.operators.map((o) => ({
        value: o.id.toString(),
        label: o.name,
    })),
);

const departmentOptions = computed(() =>
    props.departments.map((d) => ({
        value: d.id.toString(),
        label: d.name,
    })),
);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="User Management" />

        <template #actions>
            <Button size="sm" @click="openCreateModal">
                <Plus class="mr-1.5 size-4" />
                Create User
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
                :data="props.users.data"
                :sorting="sorting"
                @update:sorting="handleSortingChange"
            />

            <DataTablePagination
                :pagination="pagination"
                :base-url="usersIndex().url"
                :current-filters="tableFilters.filters"
            />
        </div>

        <!-- Create Modal -->
        <Dialog v-model:open="showCreateModal">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Create User</DialogTitle>
                    <DialogDescription>
                        Add a new user to the system.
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
                            id="create-username"
                            v-model="createForm.username"
                            label="Username"
                            :error="createForm.errors.username"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="create-email"
                            v-model="createForm.email"
                            label="Email"
                            type="email"
                            :error="createForm.errors.email"
                            required
                        />
                        <FormSelect
                            id="create-role"
                            v-model="createForm.role"
                            label="Role"
                            :error="createForm.errors.role"
                            required
                            :options="roleOptions"
                            placeholder="Select role..."
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="create-password"
                            v-model="createForm.password"
                            label="Password"
                            type="password"
                            :error="createForm.errors.password"
                            required
                        />
                        <FormField
                            id="create-password-confirmation"
                            v-model="createForm.password_confirmation"
                            label="Confirm Password"
                            type="password"
                            :error="createForm.errors.password_confirmation"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormSelect
                            id="create-operator"
                            v-model="createForm.operator_id"
                            label="Linked Operator"
                            :error="createForm.errors.operator_id"
                            :options="operatorOptions"
                            placeholder="No operator link"
                        />
                        <FormSelect
                            id="create-department"
                            v-model="createForm.department_id"
                            label="Department"
                            :error="createForm.errors.department_id"
                            :options="departmentOptions"
                            placeholder="No department"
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
                            Create User
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Modal -->
        <Dialog v-model:open="showEditModal">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Edit User</DialogTitle>
                    <DialogDescription>
                        Update user details for {{ selectedUser?.name }}.
                    </DialogDescription>
                </DialogHeader>
                <form
                    v-if="selectedUser"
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
                            id="edit-username"
                            v-model="editForm.username"
                            label="Username"
                            :error="editForm.errors.username"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="edit-email"
                            v-model="editForm.email"
                            label="Email"
                            type="email"
                            :error="editForm.errors.email"
                            required
                        />
                        <FormSelect
                            id="edit-role"
                            v-model="editForm.role"
                            label="Role"
                            :error="editForm.errors.role"
                            required
                            :options="roleOptions"
                            placeholder="Select role..."
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="edit-password"
                            v-model="editForm.password"
                            label="New Password"
                            type="password"
                            placeholder="Leave blank to keep current"
                            :error="editForm.errors.password"
                        />
                        <FormField
                            id="edit-password-confirmation"
                            v-model="editForm.password_confirmation"
                            label="Confirm New Password"
                            type="password"
                            placeholder="Leave blank to keep current"
                            :error="editForm.errors.password_confirmation"
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormSelect
                            id="edit-operator"
                            v-model="editForm.operator_id"
                            label="Linked Operator"
                            :error="editForm.errors.operator_id"
                            :options="operatorOptions"
                            placeholder="No operator link"
                        />
                        <FormSelect
                            id="edit-department"
                            v-model="editForm.department_id"
                            label="Department"
                            :error="editForm.errors.department_id"
                            :options="departmentOptions"
                            placeholder="No department"
                        />
                    </div>
                    <div class="flex items-center gap-2">
                        <Checkbox
                            id="edit-is-active"
                            v-model="editForm.is_active"
                            :disabled="selectedUser.id === authUserId"
                        />
                        <Label
                            for="edit-is-active"
                            :class="{ 'opacity-50': selectedUser.id === authUserId }"
                        >
                            Active
                        </Label>
                        <span
                            v-if="selectedUser.id === authUserId"
                            class="text-xs text-muted-foreground"
                        >
                            (Cannot deactivate your own account)
                        </span>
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
            title="Delete User"
            message="Are you sure you want to delete this user? This action can be undone by a database administrator."
            confirm-label="Delete User"
            variant="destructive"
            @update:open="showDeleteDialog = $event"
            @confirm="handleDelete"
        />
    </AppLayout>
</template>
