<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import type { ColumnDef, SortingState } from '@tanstack/vue-table';
import {
    ArrowRightCircle,
    Check,
    Download,
    Eye,
    Pencil,
    Plus,
    XCircle,
} from 'lucide-vue-next';
import { computed, h, nextTick, onMounted, ref } from 'vue';

import {
    index as cctvRequestsIndex,
    store,
    update,
    submitForApproval,
    approve as approveRoute,
    close as closeRoute,
    exportMethod,
} from '@/actions/App/Http/Controllers/CctvRequestController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DataTable from '@/components/DataTable.vue';
import DataTablePagination from '@/components/DataTablePagination.vue';
import FilterBar from '@/components/FilterBar.vue';
import FormDateInput from '@/components/FormDateInput.vue';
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
import { useTableFilters } from '@/composables/useTableFilters';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, FilterConfig, PaginationData } from '@/types';
import type {
    CctvRequestData,
    CctvRequestPageProps,
} from '@/types/cctv-request';

const props = defineProps<CctvRequestPageProps>();

const page = usePage();
const isAdmin = computed(() =>
    (page.props.auth as { roles: string[] }).roles.includes('admin'),
);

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
    { title: 'CCTV Footage Requests', href: cctvRequestsIndex().url },
];

const tableFilters = useTableFilters(cctvRequestsIndex().url, {
    date_from: props.filters.date_from ?? null,
    date_to: props.filters.date_to ?? null,
    result: props.filters.result ?? null,
    case_type: props.filters.case_type ?? null,
    barangay_id: props.filters.barangay_id ?? null,
    operator_id: props.filters.operator_id ?? null,
});

const filterConfigs: FilterConfig[] = [
    { key: 'date_from', type: 'date', label: 'From' },
    { key: 'date_to', type: 'date', label: 'To' },
    {
        key: 'result',
        type: 'select',
        label: 'Result',
        placeholder: 'All Results',
        options: [
            { value: 'POSITIVE', label: 'Positive' },
            { value: 'NEGATIVE', label: 'Negative' },
            { value: 'PENDING', label: 'Pending' },
        ],
    },
    {
        key: 'case_type',
        type: 'select',
        label: 'Case Type',
        placeholder: 'All Case Types',
        options: props.caseTypes.map((ct) => ({ value: ct, label: ct })),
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
    {
        key: 'operator_id',
        type: 'select',
        label: 'Operator',
        placeholder: 'All Operators',
        options: props.operators.map((o) => ({
            value: o.id.toString(),
            label: o.name,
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

    router.get(cctvRequestsIndex().url, params, {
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

function canEdit(request: CctvRequestData): boolean {
    return request.status === 'open' || request.status === 'for_approval';
}

function canSubmitForApproval(request: CctvRequestData): boolean {
    return request.status === 'open';
}

function canApprove(request: CctvRequestData): boolean {
    return isAdmin.value && request.status === 'for_approval';
}

function canClose(request: CctvRequestData): boolean {
    return request.status === 'open' || request.status === 'for_approval';
}

const columns: ColumnDef<CctvRequestData, unknown>[] = [
    {
        accessorKey: 'doc_number',
        header: 'Doc #',
        enableSorting: true,
    },
    {
        accessorKey: 'request_date',
        header: 'Date',
        enableSorting: true,
        cell: ({ row }) => formatDate(row.original.request_date),
    },
    {
        accessorKey: 'case_type',
        header: 'Case Type',
        enableSorting: true,
        cell: ({ row }) =>
            row.original.case_type === 'Other' && row.original.case_type_other
                ? `Other: ${row.original.case_type_other}`
                : row.original.case_type,
    },
    {
        accessorKey: 'requesting_party',
        header: 'Requesting Party',
        enableSorting: true,
    },
    {
        accessorKey: 'location',
        header: 'Location',
        enableSorting: false,
        cell: ({ row }) => row.original.location ?? '-',
    },
    {
        id: 'operator',
        header: 'Operator',
        enableSorting: false,
        cell: ({ row }) => row.original.operator?.name ?? '-',
    },
    {
        accessorKey: 'result',
        header: 'Result',
        enableSorting: true,
        cell: ({ row }) =>
            h(StatusBadge, {
                status: row.original.result.toLowerCase(),
            }),
    },
    {
        accessorKey: 'status',
        header: 'Status',
        enableSorting: true,
        cell: ({ row }) => h(StatusBadge, { status: row.original.status }),
    },
    {
        accessorKey: 'csp_number',
        header: 'CSP #',
        enableSorting: false,
        cell: ({ row }) => row.original.csp_number ?? '-',
    },
    {
        id: 'actions',
        header: 'Actions',
        enableSorting: false,
        cell: ({ row }) => {
            const request = row.original;
            const buttons = [];

            buttons.push(
                h(
                    'button',
                    {
                        class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                        title: 'View details',
                        onClick: () => openViewModal(request),
                    },
                    h(Eye, { class: 'size-4' }),
                ),
            );

            if (canEdit(request)) {
                buttons.push(
                    h(
                        'button',
                        {
                            class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
                            title: 'Edit request',
                            onClick: () => openEditModal(request),
                        },
                        h(Pencil, { class: 'size-4' }),
                    ),
                );
            }

            if (canSubmitForApproval(request)) {
                buttons.push(
                    h(
                        'button',
                        {
                            class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-blue-100 hover:text-blue-600',
                            title: 'Submit for approval',
                            onClick: () => handleSubmitForApproval(request),
                        },
                        h(ArrowRightCircle, { class: 'size-4' }),
                    ),
                );
            }

            if (canApprove(request)) {
                buttons.push(
                    h(
                        'button',
                        {
                            class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-green-100 hover:text-green-600',
                            title: 'Approve',
                            onClick: () => openApproveDialog(request),
                        },
                        h(Check, { class: 'size-4' }),
                    ),
                );
            }

            if (canClose(request)) {
                buttons.push(
                    h(
                        'button',
                        {
                            class: 'rounded p-1 text-muted-foreground transition-colors hover:bg-red-100 hover:text-red-600',
                            title: 'Close request',
                            onClick: () => openCloseDialog(request),
                        },
                        h(XCircle, { class: 'size-4' }),
                    ),
                );
            }

            return h('div', { class: 'flex items-center gap-1' }, buttons);
        },
    },
];

const pagination = computed<PaginationData>(() => ({
    current_page: props.requests.current_page,
    last_page: props.requests.last_page,
    per_page: props.requests.per_page,
    total: props.requests.total,
    from: props.requests.from ?? 0,
    to: props.requests.to ?? 0,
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

const showCreateModal = ref(false);
const showEditModal = ref(false);
const showViewModal = ref(false);
const showApproveDialog = ref(false);
const showCloseDialog = ref(false);
const selectedRequest = ref<CctvRequestData | null>(null);

function todayDate(): string {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

const createForm = useForm({
    request_date: todayDate(),
    case_type: '',
    case_type_other: '',
    requesting_party: '',
    location: '',
    barangay_id: '',
    operator_id: props.userOperatorId?.toString() ?? '',
    result: 'PENDING',
    remarks: '',
});

const editForm = useForm({
    request_date: '',
    case_type: '',
    case_type_other: '',
    requesting_party: '',
    location: '',
    barangay_id: '',
    operator_id: '',
    result: '',
    remarks: '',
});

const approveForm = useForm({
    csp_number: '',
});

function openCreateModal(): void {
    createForm.reset();
    createForm.request_date = todayDate();
    createForm.operator_id = props.userOperatorId?.toString() ?? '';
    createForm.result = 'PENDING';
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

function openEditModal(request: CctvRequestData): void {
    selectedRequest.value = request;
    editForm.request_date = request.request_date;
    editForm.case_type = request.case_type;
    editForm.case_type_other = request.case_type_other ?? '';
    editForm.requesting_party = request.requesting_party;
    editForm.location = request.location ?? '';
    editForm.barangay_id = request.barangay_id.toString();
    editForm.operator_id = request.operator_id?.toString() ?? '';
    editForm.result = request.result;
    editForm.remarks = request.remarks ?? '';
    showEditModal.value = true;
}

function submitEdit(): void {
    if (!selectedRequest.value) {
        return;
    }
    editForm.put(update(selectedRequest.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
    });
}

function openViewModal(request: CctvRequestData): void {
    selectedRequest.value = request;
    showViewModal.value = true;
}

function handleSubmitForApproval(request: CctvRequestData): void {
    router.patch(
        submitForApproval(request.id).url,
        {},
        {
            preserveScroll: true,
        },
    );
}

function openApproveDialog(request: CctvRequestData): void {
    selectedRequest.value = request;
    approveForm.reset();
    showApproveDialog.value = true;
}

function submitApprove(): void {
    if (!selectedRequest.value) {
        return;
    }
    router.patch(
        approveRoute(selectedRequest.value.id).url,
        { csp_number: approveForm.csp_number },
        {
            preserveScroll: true,
            onSuccess: () => {
                showApproveDialog.value = false;
                approveForm.reset();
            },
        },
    );
}

function openCloseDialog(request: CctvRequestData): void {
    selectedRequest.value = request;
    showCloseDialog.value = true;
}

function handleClose(): void {
    if (!selectedRequest.value) {
        return;
    }
    router.patch(
        closeRoute(selectedRequest.value.id).url,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                showCloseDialog.value = false;
            },
        },
    );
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

const caseTypeOptions = computed(() =>
    props.caseTypes.map((ct) => ({ value: ct, label: ct })),
);

const resultOptions = [
    { value: 'POSITIVE', label: 'Positive' },
    { value: 'NEGATIVE', label: 'Negative' },
    { value: 'PENDING', label: 'Pending' },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="CCTV Footage Requests" />

        <template #actions>
            <div class="flex items-center gap-2">
                <Button variant="outline" size="sm" @click="handleExport">
                    <Download class="mr-1.5 size-4" />
                    Export
                </Button>
                <Button size="sm" @click="openCreateModal">
                    <Plus class="mr-1.5 size-4" />
                    New Request
                </Button>
            </div>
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
                :data="props.requests.data"
                :sorting="sorting"
                @update:sorting="handleSortingChange"
            />

            <DataTablePagination
                :pagination="pagination"
                :base-url="cctvRequestsIndex().url"
                :current-filters="tableFilters.filters"
            />
        </div>

        <!-- Create Modal -->
        <Dialog v-model:open="showCreateModal">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>New CCTV Request</DialogTitle>
                    <DialogDescription>
                        Create a new CCTV footage request.
                    </DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitCreate">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormDateInput
                            id="create-request-date"
                            v-model="createForm.request_date"
                            label="Request Date"
                            :error="createForm.errors.request_date"
                            required
                        />
                        <FormSelect
                            id="create-case-type"
                            v-model="createForm.case_type"
                            label="Case Type"
                            :error="createForm.errors.case_type"
                            required
                            :options="caseTypeOptions"
                            placeholder="Select case type..."
                        />
                    </div>
                    <div
                        v-if="createForm.case_type === 'Other'"
                        class="grid grid-cols-1"
                    >
                        <FormField
                            id="create-case-type-other"
                            v-model="createForm.case_type_other"
                            label="Specify Case Type"
                            :error="createForm.errors.case_type_other"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="create-requesting-party"
                            v-model="createForm.requesting_party"
                            label="Requesting Party"
                            :error="createForm.errors.requesting_party"
                            required
                        />
                        <FormSelect
                            id="create-barangay"
                            v-model="createForm.barangay_id"
                            label="Barangay"
                            :error="createForm.errors.barangay_id"
                            required
                            :options="barangayOptions"
                            placeholder="Select barangay..."
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="create-location"
                            v-model="createForm.location"
                            label="Location"
                            :error="createForm.errors.location"
                        />
                        <FormSelect
                            id="create-operator"
                            v-model="createForm.operator_id"
                            label="Operator"
                            :error="createForm.errors.operator_id"
                            :options="operatorOptions"
                            placeholder="Select operator..."
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormSelect
                            id="create-result"
                            v-model="createForm.result"
                            label="Result"
                            :error="createForm.errors.result"
                            :options="resultOptions"
                            placeholder="Select result..."
                        />
                    </div>
                    <FormTextarea
                        id="create-remarks"
                        v-model="createForm.remarks"
                        label="Remarks"
                        :error="createForm.errors.remarks"
                    />
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="showCreateModal = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="createForm.processing">
                            Create Request
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit Modal -->
        <Dialog v-model:open="showEditModal">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Edit CCTV Request</DialogTitle>
                    <DialogDescription>
                        Update the CCTV footage request details.
                    </DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitEdit">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormDateInput
                            id="edit-request-date"
                            v-model="editForm.request_date"
                            label="Request Date"
                            :error="editForm.errors.request_date"
                            required
                        />
                        <FormSelect
                            id="edit-case-type"
                            v-model="editForm.case_type"
                            label="Case Type"
                            :error="editForm.errors.case_type"
                            required
                            :options="caseTypeOptions"
                            placeholder="Select case type..."
                        />
                    </div>
                    <div
                        v-if="editForm.case_type === 'Other'"
                        class="grid grid-cols-1"
                    >
                        <FormField
                            id="edit-case-type-other"
                            v-model="editForm.case_type_other"
                            label="Specify Case Type"
                            :error="editForm.errors.case_type_other"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="edit-requesting-party"
                            v-model="editForm.requesting_party"
                            label="Requesting Party"
                            :error="editForm.errors.requesting_party"
                            required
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
                        <FormField
                            id="edit-location"
                            v-model="editForm.location"
                            label="Location"
                            :error="editForm.errors.location"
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
                        <FormSelect
                            id="edit-result"
                            v-model="editForm.result"
                            label="Result"
                            :error="editForm.errors.result"
                            :options="resultOptions"
                            placeholder="Select result..."
                        />
                    </div>
                    <FormTextarea
                        id="edit-remarks"
                        v-model="editForm.remarks"
                        label="Remarks"
                        :error="editForm.errors.remarks"
                    />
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

        <!-- View Modal -->
        <Dialog v-model:open="showViewModal">
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle>Request Details</DialogTitle>
                    <DialogDescription>
                        {{ selectedRequest?.doc_number }}
                    </DialogDescription>
                </DialogHeader>
                <div v-if="selectedRequest" class="space-y-4">
                    <div class="flex items-center gap-2">
                        <StatusBadge :status="selectedRequest.status" />
                        <StatusBadge
                            :status="selectedRequest.result.toLowerCase()"
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                        <div>
                            <span class="text-muted-foreground">Doc #</span>
                            <p class="font-medium">
                                {{ selectedRequest.doc_number }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Date</span>
                            <p class="font-medium">
                                {{ formatDate(selectedRequest.request_date) }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Case Type</span>
                            <p class="font-medium">
                                {{
                                    selectedRequest.case_type === 'Other' &&
                                    selectedRequest.case_type_other
                                        ? `Other: ${selectedRequest.case_type_other}`
                                        : selectedRequest.case_type
                                }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground"
                                >Requesting Party</span
                            >
                            <p class="font-medium">
                                {{ selectedRequest.requesting_party }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Barangay</span>
                            <p class="font-medium">
                                {{ selectedRequest.barangay?.name ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Location</span>
                            <p class="font-medium">
                                {{ selectedRequest.location ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">Operator</span>
                            <p class="font-medium">
                                {{ selectedRequest.operator?.name ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="text-muted-foreground">CSP #</span>
                            <p class="font-medium">
                                {{ selectedRequest.csp_number ?? '-' }}
                            </p>
                        </div>
                    </div>
                    <div v-if="selectedRequest.remarks" class="text-sm">
                        <span class="text-muted-foreground">Remarks</span>
                        <p class="font-medium">
                            {{ selectedRequest.remarks }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2 border-t pt-4">
                        <Button
                            v-if="canSubmitForApproval(selectedRequest)"
                            size="sm"
                            variant="outline"
                            @click="
                                showViewModal = false;
                                handleSubmitForApproval(selectedRequest!);
                            "
                        >
                            <ArrowRightCircle class="mr-1.5 size-4" />
                            Submit for Approval
                        </Button>
                        <Button
                            v-if="canApprove(selectedRequest)"
                            size="sm"
                            @click="
                                showViewModal = false;
                                openApproveDialog(selectedRequest!);
                            "
                        >
                            <Check class="mr-1.5 size-4" />
                            Approve
                        </Button>
                        <Button
                            v-if="canClose(selectedRequest)"
                            size="sm"
                            variant="outline"
                            @click="
                                showViewModal = false;
                                openCloseDialog(selectedRequest!);
                            "
                        >
                            <XCircle class="mr-1.5 size-4" />
                            Close
                        </Button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>

        <!-- Approve Dialog -->
        <Dialog v-model:open="showApproveDialog">
            <DialogContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle>Approve Request</DialogTitle>
                    <DialogDescription>
                        Enter the CSP number to approve this request.
                    </DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitApprove">
                    <FormField
                        id="approve-csp-number"
                        v-model="approveForm.csp_number"
                        label="CSP Number"
                        required
                    />
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="showApproveDialog = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="!approveForm.csp_number"
                        >
                            Approve
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Close Confirmation -->
        <ConfirmDialog
            :open="showCloseDialog"
            title="Close Request"
            message="Are you sure you want to close this request? This action cannot be undone."
            confirm-label="Close Request"
            variant="destructive"
            @update:open="showCloseDialog = $event"
            @confirm="handleClose"
        />
    </AppLayout>
</template>
