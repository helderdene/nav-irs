<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { Pencil } from 'lucide-vue-next';
import { computed, onUnmounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type {
    DynamicIncidentFormData,
    IncidentTypeData,
    PhotoSlotDef,
} from './types';

type Props = {
    form: InertiaForm<DynamicIncidentFormData>;
    operators: { id: number; name: string; team: string }[];
    barangays: { id: number; name: string }[];
    selectedType: IncidentTypeData | null;
    photoSlots: PhotoSlotDef[];
    isEnforcer: boolean;
    sourceTypeOptions: { value: string; label: string }[];
    hasDetailsStep: boolean;
};

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'edit', step: number): void;
}>();

const operatorName = computed(() => {
    const op = props.operators.find(
        (o) => String(o.id) === String(props.form.operator_id),
    );
    return op ? `${op.name} (${op.team})` : '-';
});

const barangayName = computed(() => {
    const b = props.barangays.find(
        (bg) => String(bg.id) === String(props.form.barangay_id),
    );
    return b ? b.name : '-';
});

const sourceTypeLabel = computed(() => {
    const opt = props.sourceTypeOptions.find(
        (o) => o.value === props.form.source_type,
    );
    return opt ? opt.label : '-';
});

const nonPhotoFields = computed(() =>
    (props.selectedType?.field_schema ?? [])
        .filter((f) => f.type !== 'photo')
        .sort((a, b) => a.sort_order - b.sort_order),
);

function displayValue(
    field: { type: string },
    value: string | boolean | null | undefined,
): string {
    if (field.type === 'checkbox') {
        return value ? 'Yes' : 'No';
    }
    if (value === null || value === undefined || value === '') {
        return '-';
    }
    return String(value);
}

// Photo step number: if details step exists, photos are at step 3's position in the final step
// The submit/review step contains photos, so Edit goes to the current step for photos section
const photoEditStep = computed(() => (props.hasDetailsStep ? 4 : 3));

const detailsEditStep = computed(() => (props.hasDetailsStep ? 3 : 2));

// Manage photo preview URLs to avoid memory leaks
const previewUrls = ref<Record<string, string>>({});

function updatePreviews(): void {
    for (const url of Object.values(previewUrls.value)) {
        URL.revokeObjectURL(url);
    }
    const urls: Record<string, string> = {};
    for (const slot of props.photoSlots) {
        const file = props.form.photos[slot.key];
        if (file) {
            urls[slot.key] = URL.createObjectURL(file);
        }
    }
    previewUrls.value = urls;
}

watch(
    () => props.photoSlots.map((s) => props.form.photos[s.key]),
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
            file: props.form.photos[slot.key],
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

        <!-- Section: Incident Info -->
        <Card>
            <CardHeader class="flex flex-row items-center justify-between pb-2">
                <CardTitle class="text-sm font-semibold"
                    >Incident Info</CardTitle
                >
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
                        <dd class="font-medium">
                            {{ form.location || '-' }}
                        </dd>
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

        <!-- Section: Type Details (dynamic custom fields) -->
        <Card v-if="nonPhotoFields.length > 0">
            <CardHeader class="flex flex-row items-center justify-between pb-2">
                <CardTitle class="text-sm font-semibold">{{
                    (selectedType?.name ?? '') + ' Details'
                }}</CardTitle>
                <Button
                    variant="ghost"
                    size="sm"
                    @click="emit('edit', detailsEditStep)"
                >
                    <Pencil class="mr-1 size-3.5" /> Edit
                </Button>
            </CardHeader>
            <CardContent>
                <dl class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                    <div v-for="field in nonPhotoFields" :key="field.key">
                        <dt class="text-muted-foreground">
                            {{ field.label }}
                        </dt>
                        <dd class="font-medium">
                            {{
                                displayValue(
                                    field,
                                    form.custom_fields[field.key],
                                )
                            }}
                        </dd>
                    </div>
                </dl>
            </CardContent>
        </Card>

        <!-- Section: Photos -->
        <Card>
            <CardHeader class="flex flex-row items-center justify-between pb-2">
                <CardTitle class="text-sm font-semibold">Photos</CardTitle>
                <Button
                    variant="ghost"
                    size="sm"
                    @click="emit('edit', photoEditStep)"
                >
                    <Pencil class="mr-1 size-3.5" /> Edit
                </Button>
            </CardHeader>
            <CardContent>
                <div v-if="photoFiles.length > 0" class="flex flex-wrap gap-3">
                    <div
                        v-for="photo in photoFiles"
                        :key="photo.key"
                        class="text-center"
                    >
                        <div
                            class="size-20 overflow-hidden rounded-lg border bg-gray-50"
                        >
                            <img
                                v-if="photo.previewUrl"
                                :src="photo.previewUrl"
                                :alt="photo.label"
                                class="size-full object-cover"
                            />
                        </div>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ photo.label }}
                        </p>
                    </div>
                </div>
                <p v-else class="text-sm text-muted-foreground">
                    No photos attached
                </p>
            </CardContent>
        </Card>

        <!-- Section: Reporter & Ticket -->
        <Card v-if="!isEnforcer">
            <CardHeader class="flex flex-row items-center justify-between pb-2">
                <CardTitle class="text-sm font-semibold"
                    >Reporter & Ticket</CardTitle
                >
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
                            <dd class="font-medium">
                                {{ form.reporter_name }}
                            </dd>
                        </div>
                        <div v-if="form.reporter_phone">
                            <dt class="text-muted-foreground">
                                Reporter Phone
                            </dt>
                            <dd class="font-medium">
                                {{ form.reporter_phone }}
                            </dd>
                        </div>
                    </dl>
                </template>
                <p v-else class="text-sm text-muted-foreground">
                    No reporter -- no ticket will be created
                </p>
            </CardContent>
        </Card>
    </div>
</template>
