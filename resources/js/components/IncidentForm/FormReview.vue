<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Pencil } from 'lucide-vue-next';
import type { InertiaForm } from '@inertiajs/vue3';
import type { IncidentFormData, PhotoSlotDef, TypeConfigEntry } from './types';
import { computed, onUnmounted, ref, watch } from 'vue';

type Props = {
    form: InertiaForm<IncidentFormData>;
    operators: { id: number; name: string; team: string }[];
    barangays: { id: number; name: string }[];
    selectedType: string | null;
    typeConfig: TypeConfigEntry | null;
    photoSlots: PhotoSlotDef[];
    isEnforcer: boolean;
    sourceTypeOptions: { value: string; label: string }[];
};

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'edit', step: number): void;
}>();

const operatorName = computed(() => {
    const op = props.operators.find((o) => String(o.id) === String(props.form.operator_id));
    return op ? `${op.name} (${op.team})` : '-';
});

const barangayName = computed(() => {
    const b = props.barangays.find((bg) => String(bg.id) === String(props.form.barangay_id));
    return b ? b.name : '-';
});

const sourceTypeLabel = computed(() => {
    const opt = props.sourceTypeOptions.find((o) => o.value === props.form.source_type);
    return opt ? opt.label : '-';
});

type ReviewField = { label: string; value: string | null };

const typeSpecificFields = computed((): ReviewField[] => {
    const type = props.selectedType;
    if (!type) {
        return [];
    }
    const fields: ReviewField[] = [];

    if (type === 'request') {
        fields.push({ label: 'Case Type', value: props.form.case_type });
        if (props.form.case_type === 'Other') {
            fields.push({ label: 'Case Type (Other)', value: props.form.case_type_other });
        }
        fields.push({ label: 'Received By (MO)', value: props.form.requesting_party });
        fields.push({ label: 'Result', value: props.form.result });
    }

    if (type === 'vio-ovr') {
        fields.push({ label: 'Violation Type', value: props.form.violation_type });
        fields.push({ label: 'Vehicle Type', value: props.form.vehicle_type });
        fields.push({ label: 'Plate Number', value: props.form.plate_number });
        fields.push({ label: 'CTPMO Enforcer', value: props.form.ctpmo_name });
        fields.push({ label: 'OVR / Citation Number', value: props.form.ovr_number });
    }

    if (type === 'vio-no-ovr') {
        fields.push({ label: 'Violation Type', value: props.form.violation_type });
        fields.push({ label: 'Vehicle Type', value: props.form.vehicle_type });
        fields.push({ label: 'Plate Number', value: props.form.plate_number });
        fields.push({ label: 'Action Taken', value: props.form.action_taken });
        fields.push({ label: 'Outcome', value: props.form.outcome });
    }

    if (type === 'accident') {
        fields.push({ label: 'Party Type', value: props.form.party_type });
        fields.push({ label: 'Vehicles Involved', value: props.form.vehicles });
    }

    if (type === 'apprehension') {
        fields.push({ label: 'Violation Type', value: props.form.violation_type });
        fields.push({ label: 'Vehicle Type', value: props.form.vehicle_type });
        fields.push({ label: 'Plate Number', value: props.form.plate_number });
        fields.push({ label: 'CTPMO / Apprehending Officer', value: props.form.ctpmo_name });
        fields.push({ label: 'NV-Series OVR Number', value: props.form.ovr_number });
    }

    if (type === 'waste') {
        fields.push({ label: 'CENRO Ticket No.', value: props.form.ticket_number });
        fields.push({ label: 'Action Taken', value: props.form.action_taken });
        fields.push({ label: 'CENRO Notes', value: props.form.cenro_notes });
        fields.push({ label: 'Cleanup Date/Time', value: props.form.cleanup_datetime });
    }

    if (type === 'electrical') {
        fields.push({ label: 'Action Taken', value: props.form.action_taken });
    }

    return fields;
});

// Manage photo preview URLs to avoid memory leaks
const previewUrls = ref<Record<string, string>>({});

function updatePreviews(): void {
    // Revoke old URLs
    for (const url of Object.values(previewUrls.value)) {
        URL.revokeObjectURL(url);
    }
    const urls: Record<string, string> = {};
    for (const slot of props.photoSlots) {
        const file = props.form[slot.key as keyof IncidentFormData] as File | null;
        if (file) {
            urls[slot.key] = URL.createObjectURL(file);
        }
    }
    previewUrls.value = urls;
}

watch(
    () => props.photoSlots.map((s) => props.form[s.key as keyof IncidentFormData]),
    updatePreviews,
    { immediate: true },
);

onUnmounted(() => {
    for (const url of Object.values(previewUrls.value)) {
        URL.revokeObjectURL(url);
    }
});

const photoFiles = computed(() => {
    return props.photoSlots
        .map((slot) => ({
            label: slot.label,
            key: slot.key,
            file: props.form[slot.key as keyof IncidentFormData] as File | null,
            previewUrl: previewUrls.value[slot.key] ?? null,
        }))
        .filter((p) => p.file != null);
});
</script>

<template>
    <div class="space-y-4">
        <h3 class="text-lg font-semibold text-foreground">Review & Submit</h3>
        <p class="text-sm text-muted-foreground">
            Review the information below before submitting.
        </p>

        <!-- Section 1: Incident Type & Doc Number -->
        <Card>
            <CardHeader class="flex flex-row items-center justify-between pb-2">
                <CardTitle class="text-sm font-semibold">Incident Type</CardTitle>
                <Button variant="ghost" size="sm" @click="emit('edit', 1)">
                    <Pencil class="mr-1 size-3.5" /> Edit
                </Button>
            </CardHeader>
            <CardContent>
                <dl class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-muted-foreground">Type</dt>
                        <dd class="font-medium">{{ typeConfig?.label ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Document Number</dt>
                        <dd class="font-medium">{{ form.doc_number ?? '-' }}</dd>
                    </div>
                </dl>
            </CardContent>
        </Card>

        <!-- Section 2: Basic Info -->
        <Card>
            <CardHeader class="flex flex-row items-center justify-between pb-2">
                <CardTitle class="text-sm font-semibold">Basic Information</CardTitle>
                <Button variant="ghost" size="sm" @click="emit('edit', 2)">
                    <Pencil class="mr-1 size-3.5" /> Edit
                </Button>
            </CardHeader>
            <CardContent>
                <dl class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-muted-foreground">Date</dt>
                        <dd class="font-medium">{{ form.date ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Time</dt>
                        <dd class="font-medium">{{ form.time || '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Location</dt>
                        <dd class="font-medium">{{ form.location || '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Barangay</dt>
                        <dd class="font-medium">{{ barangayName }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Assigned Operator</dt>
                        <dd class="font-medium">{{ operatorName }}</dd>
                    </div>
                    <div v-if="form.notes">
                        <dt class="text-muted-foreground">Notes</dt>
                        <dd class="font-medium">{{ form.notes }}</dd>
                    </div>
                </dl>
            </CardContent>
        </Card>

        <!-- Section: Reporter & Ticket -->
        <Card v-if="!isEnforcer">
            <CardHeader class="flex flex-row items-center justify-between pb-2">
                <CardTitle class="text-sm font-semibold">Reporter & Ticket</CardTitle>
                <Button variant="ghost" size="sm" @click="emit('edit', 2)">
                    <Pencil class="mr-1 size-3.5" /> Edit
                </Button>
            </CardHeader>
            <CardContent>
                <template v-if="form.source_type">
                    <dl class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-muted-foreground">Source Type</dt>
                            <dd class="font-medium">{{ sourceTypeLabel }}</dd>
                        </div>
                        <div v-if="form.reporter_name">
                            <dt class="text-muted-foreground">Reporter Name</dt>
                            <dd class="font-medium">{{ form.reporter_name }}</dd>
                        </div>
                        <div v-if="form.reporter_phone">
                            <dt class="text-muted-foreground">Reporter Phone</dt>
                            <dd class="font-medium">{{ form.reporter_phone }}</dd>
                        </div>
                    </dl>
                </template>
                <p v-else class="text-sm text-muted-foreground">
                    No reporter -- no ticket will be created
                </p>
            </CardContent>
        </Card>

        <!-- Section 3: Type-Specific Details -->
        <Card v-if="typeSpecificFields.length > 0">
            <CardHeader class="flex flex-row items-center justify-between pb-2">
                <CardTitle class="text-sm font-semibold">{{ typeConfig?.step3Label ?? 'Details' }}</CardTitle>
                <Button variant="ghost" size="sm" @click="emit('edit', 3)">
                    <Pencil class="mr-1 size-3.5" /> Edit
                </Button>
            </CardHeader>
            <CardContent>
                <dl class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                    <div v-for="field in typeSpecificFields" :key="field.label">
                        <dt class="text-muted-foreground">{{ field.label }}</dt>
                        <dd class="font-medium">{{ field.value || '-' }}</dd>
                    </div>
                </dl>
            </CardContent>
        </Card>

        <!-- Section 4: Photos -->
        <Card>
            <CardHeader class="flex flex-row items-center justify-between pb-2">
                <CardTitle class="text-sm font-semibold">Photos</CardTitle>
                <Button variant="ghost" size="sm" @click="emit('edit', 4)">
                    <Pencil class="mr-1 size-3.5" /> Edit
                </Button>
            </CardHeader>
            <CardContent>
                <div v-if="photoFiles.length > 0" class="flex flex-wrap gap-3">
                    <div v-for="photo in photoFiles" :key="photo.key" class="text-center">
                        <div class="size-20 overflow-hidden rounded-lg border bg-gray-50">
                            <img
                                v-if="photo.previewUrl"
                                :src="photo.previewUrl"
                                :alt="photo.label"
                                class="size-full object-cover"
                            />
                        </div>
                        <p class="mt-1 text-xs text-muted-foreground">{{ photo.label }}</p>
                    </div>
                </div>
                <p v-else class="text-sm text-muted-foreground">No photos attached</p>
            </CardContent>
        </Card>
    </div>
</template>
