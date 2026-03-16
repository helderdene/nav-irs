<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

import {
    assign as ticketAssign,
    index as ticketsIndex,
    sendSms as ticketSendSms,
    transition as ticketTransition,
} from '@/actions/App/Http/Controllers/TicketController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import FormSelect from '@/components/FormSelect.vue';
import SmsHistoryCard from '@/components/SmsHistoryCard.vue';
import FormTextarea from '@/components/FormTextarea.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import TicketTimeline from '@/components/TicketTimeline.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { SmsLogEntry, TicketDetail } from '@/types/ticket';

interface TicketShowProps {
    ticket: TicketDetail;
    canSeePhone: boolean;
    canAssign: boolean;
    canTransition: boolean;
    canSendSms: boolean;
    smsLogs: SmsLogEntry[];
    smsMessagePreview: string;
    currentUserRole: string;
    departments: { id: number; name: string }[];
}

const props = defineProps<TicketShowProps>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Tickets', href: ticketsIndex().url },
    { title: props.ticket.tracking_number, href: '#' },
];

const assignForm = useForm({
    department_id: '',
});

const transitionForm = useForm({
    status: '',
    note: '',
});

const showResolveModal = ref(false);
const showCloseDialog = ref(false);
const showSmsDialog = ref(false);

const smsForm = useForm({});

const isOpen = computed(() => props.ticket.status === 'open');
const isAssigned = computed(() => props.ticket.status === 'assigned');
const isInProgress = computed(() => props.ticket.status === 'in_progress');
const isResolved = computed(() => props.ticket.status === 'resolved');
const isClosed = computed(() => props.ticket.status === 'closed');
const isEnforcer = computed(() => props.currentUserRole === 'enforcer');

const departmentOptions = computed(() =>
    props.departments.map((d) => ({ value: d.id.toString(), label: d.name })),
);

function submitAssign(): void {
    assignForm.patch(ticketAssign(props.ticket.id).url, {
        preserveScroll: true,
    });
}

function submitTransition(status: string, note?: string): void {
    transitionForm.status = status;
    transitionForm.note = note ?? '';
    transitionForm.patch(ticketTransition(props.ticket.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showResolveModal.value = false;
            showCloseDialog.value = false;
        },
    });
}

function handleStartProgress(): void {
    submitTransition('in_progress');
}

function openResolveModal(): void {
    transitionForm.note = '';
    transitionForm.clearErrors();
    showResolveModal.value = true;
}

function submitResolve(): void {
    submitTransition('resolved', transitionForm.note);
}

function handleClose(): void {
    submitTransition('closed');
}

function submitSendSms(): void {
    smsForm.post(ticketSendSms(props.ticket.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            showSmsDialog.value = false;
        },
    });
}

function formatDate(d: string): string {
    const date = new Date(d);
    const mm = String(date.getMonth() + 1).padStart(2, '0');
    const dd = String(date.getDate()).padStart(2, '0');
    const yyyy = date.getFullYear();
    return `${mm}/${dd}/${yyyy}`;
}

function formatDateTime(d: string | null): string {
    if (!d) {
        return '--';
    }
    const date = new Date(d);
    const mm = String(date.getMonth() + 1).padStart(2, '0');
    const dd = String(date.getDate()).padStart(2, '0');
    const yyyy = date.getFullYear();
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${mm}/${dd}/${yyyy} ${hours}:${minutes}`;
}

function sourceTypeLabel(value: string | null): string {
    if (!value) {
        return '--';
    }
    const labels: Record<string, string> = {
        cctv: 'CCTV Monitoring',
        public: 'Public Report',
        responder: 'Responder Report',
        barangay: 'Barangay Report',
    };
    return labels[value] ?? value;
}
</script>

<template>
    <Head :title="ticket.tracking_number" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-4 md:p-6">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-[7fr_3fr]">
                <!-- LEFT COLUMN -->
                <div class="space-y-6">
                    <!-- Ticket Info Card -->
                    <div class="rounded-xl border bg-white p-6">
                        <div class="flex items-center gap-3">
                            <h1 class="font-mono text-lg font-semibold">
                                {{ ticket.tracking_number }}
                            </h1>
                            <StatusBadge :status="ticket.status" />
                        </div>

                        <div
                            class="mt-4 grid grid-cols-2 gap-x-6 gap-y-4 text-sm"
                        >
                            <div>
                                <div class="text-xs text-muted-foreground">
                                    Incident Type
                                </div>
                                <div class="font-medium">
                                    {{ ticket.incident_type_label }}
                                </div>
                            </div>
                            <div>
                                <div class="text-xs text-muted-foreground">
                                    Department
                                </div>
                                <div class="font-medium">
                                    {{ ticket.department?.name ?? '--' }}
                                </div>
                            </div>
                            <div>
                                <div class="text-xs text-muted-foreground">
                                    Reporter Name
                                </div>
                                <div class="font-medium">
                                    {{ ticket.reporter_name ?? '--' }}
                                </div>
                            </div>
                            <div v-if="canSeePhone">
                                <div class="text-xs text-muted-foreground">
                                    Reporter Phone
                                </div>
                                <div class="font-medium">
                                    {{ ticket.reporter_phone ?? '--' }}
                                </div>
                            </div>
                            <div>
                                <div class="text-xs text-muted-foreground">
                                    Source Type
                                </div>
                                <div class="font-medium">
                                    {{ sourceTypeLabel(ticket.source_type) }}
                                </div>
                            </div>
                            <div>
                                <div class="text-xs text-muted-foreground">
                                    Created By
                                </div>
                                <div class="font-medium">
                                    {{ ticket.creator?.name ?? '--' }}
                                </div>
                            </div>
                            <div>
                                <div class="text-xs text-muted-foreground">
                                    Date Created
                                </div>
                                <div class="font-medium">
                                    {{ formatDate(ticket.created_at) }}
                                </div>
                            </div>
                            <div v-if="ticket.assigned_at">
                                <div class="text-xs text-muted-foreground">
                                    Assigned At
                                </div>
                                <div class="font-medium">
                                    {{ formatDateTime(ticket.assigned_at) }}
                                </div>
                            </div>
                            <div v-if="ticket.resolved_at">
                                <div class="text-xs text-muted-foreground">
                                    Resolved At
                                </div>
                                <div class="font-medium">
                                    {{ formatDateTime(ticket.resolved_at) }}
                                </div>
                            </div>
                            <div
                                v-if="ticket.resolution_notes"
                                class="col-span-2"
                            >
                                <div class="text-xs text-muted-foreground">
                                    Resolution Notes
                                </div>
                                <div class="font-medium">
                                    {{ ticket.resolution_notes }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Status History Timeline -->
                    <TicketTimeline :entries="ticket.timeline" />

                    <!-- SMS History -->
                    <SmsHistoryCard v-if="canSendSms" :logs="smsLogs" />
                </div>

                <!-- RIGHT COLUMN: Actions Card -->
                <div v-if="canAssign || canTransition" class="space-y-6">
                    <div class="space-y-4 rounded-xl border bg-white p-6">
                        <h2 class="text-sm font-semibold">Actions</h2>

                        <!-- Assignment section: only when open AND canAssign -->
                        <div v-if="isOpen && canAssign" class="space-y-3">
                            <FormSelect
                                id="assign-department"
                                v-model="assignForm.department_id"
                                label="Department"
                                :error="assignForm.errors.department_id"
                                :options="departmentOptions"
                                placeholder="Select department..."
                            />
                            <Button
                                class="w-full"
                                :disabled="
                                    assignForm.processing ||
                                    !assignForm.department_id
                                "
                                @click="submitAssign"
                            >
                                Assign Department
                            </Button>
                        </div>

                        <!-- Assigned department display (when already assigned) -->
                        <div
                            v-if="!isOpen && ticket.department"
                            class="text-sm"
                        >
                            <div class="text-xs text-muted-foreground">
                                Assigned Department
                            </div>
                            <div class="font-medium">
                                {{ ticket.department.name }}
                            </div>
                        </div>

                        <!-- Status transition buttons -->
                        <div v-if="canTransition" class="space-y-2">
                            <!-- Start Progress: visible for assigned status -->
                            <Button
                                v-if="isAssigned && (canAssign || isEnforcer)"
                                class="w-full"
                                :disabled="transitionForm.processing"
                                @click="handleStartProgress"
                            >
                                Start Progress
                            </Button>

                            <!-- Resolve: visible for in_progress status -->
                            <Button
                                v-if="isInProgress && (canAssign || isEnforcer)"
                                class="w-full"
                                :disabled="transitionForm.processing"
                                @click="openResolveModal"
                            >
                                Resolve Ticket
                            </Button>

                            <!-- Close: visible for resolved status, admin/operator only -->
                            <Button
                                v-if="isResolved && canAssign"
                                variant="outline"
                                class="w-full"
                                :disabled="transitionForm.processing"
                                @click="showCloseDialog = true"
                            >
                                Close Ticket
                            </Button>
                        </div>

                        <!-- SMS Section -->
                        <div v-if="canSendSms" class="border-t pt-4">
                            <Button
                                v-if="ticket.reporter_phone"
                                class="w-full"
                                :disabled="smsForm.processing"
                                @click="showSmsDialog = true"
                            >
                                Send SMS Update
                            </Button>
                            <p
                                v-else
                                class="text-sm text-muted-foreground"
                            >
                                No phone number available for SMS
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Resolution Notes Modal -->
        <Dialog v-model:open="showResolveModal">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Resolve Ticket</DialogTitle>
                    <DialogDescription>
                        Provide resolution details for this ticket.
                    </DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitResolve">
                    <FormTextarea
                        id="resolve-note"
                        v-model="transitionForm.note"
                        label="Resolution Notes"
                        :error="transitionForm.errors.note"
                        required
                    />
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="showResolveModal = false"
                        >
                            Go Back
                        </Button>
                        <Button
                            type="submit"
                            :disabled="
                                transitionForm.processing ||
                                !transitionForm.note.trim()
                            "
                        >
                            Resolve Ticket
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Close Ticket Confirmation -->
        <ConfirmDialog
            :open="showCloseDialog"
            title="Close Ticket"
            message="Are you sure you want to close this ticket? Closed tickets cannot be reopened."
            confirm-label="Close Ticket"
            variant="destructive"
            @update:open="showCloseDialog = $event"
            @confirm="handleClose"
        />

        <!-- SMS Send Confirmation Dialog -->
        <Dialog v-model:open="showSmsDialog">
            <DialogContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle>Send SMS Update</DialogTitle>
                    <DialogDescription>
                        Review the message before sending.
                    </DialogDescription>
                </DialogHeader>
                <div class="rounded-lg bg-muted p-4 text-sm">
                    <div class="font-mono font-medium">
                        To: {{ ticket.reporter_phone }}
                    </div>
                    <div class="mt-2 whitespace-pre-line">
                        {{ smsMessagePreview }}
                    </div>
                </div>
                <DialogFooter>
                    <Button
                        variant="outline"
                        @click="showSmsDialog = false"
                    >
                        Don't Send
                    </Button>
                    <Button
                        :disabled="smsForm.processing"
                        @click="submitSendSms"
                    >
                        Send SMS
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
