<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { storeDynamic } from '@/actions/App/Http/Controllers/IncidentController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import FormDateInput from '@/components/FormDateInput.vue';
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';
import FormTextarea from '@/components/FormTextarea.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import DynamicFields from './DynamicFields.vue';
import DynamicFormReview from './DynamicFormReview.vue';
import DynamicTypeSelector from './DynamicTypeSelector.vue';
import FormStepper from './FormStepper.vue';
import PhotoStep from './PhotoStep.vue';
import type {
    CategoryData,
    DynamicIncidentFormData,
    IncidentTypeData,
    PhotoSlotDef,
} from './types';

type Props = {
    categories: CategoryData[];
    operators: { id: number; name: string; team: string }[];
    barangays: { id: number; name: string }[];
    sourceTypeOptions: { value: string; label: string }[];
    preselectedTypeSlug?: string | null;
};

const props = withDefaults(defineProps<Props>(), {
    preselectedTypeSlug: null,
});

const page = usePage();
const authUser = computed(
    () => page.props.auth as { user: { name: string }; roles: string[] },
);
const isEnforcer = computed(() => authUser.value.roles.includes('enforcer'));

const currentStep = ref(1);
const selectedType = ref<IncidentTypeData | null>(null);
const stepErrors = ref<Record<string, string>>({});
const showDiscardDialog = ref(false);
const maxCompletedStep = ref(0);

const form = useForm<DynamicIncidentFormData>({
    incident_type_id: null,
    date: new Date().toISOString().slice(0, 10),
    time: '',
    location: '',
    barangay_id: null,
    operator_id: null,
    notes: '',
    custom_fields: {},
    photos: {},
    source_type: null,
    reporter_name: null,
    reporter_phone: null,
});

const nonPhotoFields = computed(
    () =>
        selectedType.value?.field_schema
            .filter((f) => f.type !== 'photo')
            .sort((a, b) => a.sort_order - b.sort_order) ?? [],
);

const photoFields = computed(
    () =>
        selectedType.value?.field_schema
            .filter((f) => f.type === 'photo')
            .sort((a, b) => a.sort_order - b.sort_order) ?? [],
);

const hasDetailsStep = computed(() => nonPhotoFields.value.length > 0);

const photoSlots = computed(
    (): PhotoSlotDef[] =>
        photoFields.value.map((f) => ({
            key: f.key,
            label: f.label,
            required: f.required,
        })),
);

const steps = computed(() => {
    const s = [
        { number: 1, label: 'Type' },
        { number: 2, label: 'Info' },
    ];
    if (hasDetailsStep.value) {
        s.push({ number: s.length + 1, label: 'Details' });
    }
    s.push({ number: s.length + 1, label: 'Submit' });
    return s;
});

const stepMap = computed(() => ({
    type: 1,
    info: 2,
    details: hasDetailsStep.value ? 3 : -1,
    submit: hasDetailsStep.value ? 4 : 3,
}));

const operatorOptions = computed(() =>
    props.operators.map((op) => ({
        value: String(op.id),
        label: `${op.name} (${op.team})`,
    })),
);

const barangayOptions = computed(() =>
    props.barangays.map((b) => ({
        value: String(b.id),
        label: b.name,
    })),
);

function handleTypeSelect(type: IncidentTypeData): void {
    selectedType.value = type;
}

watch(selectedType, (newType) => {
    if (!newType) {
        return;
    }

    form.incident_type_id = newType.id;

    // Reset custom_fields based on schema
    const newCustomFields: Record<string, string | boolean | null> = {};
    for (const field of newType.field_schema) {
        if (field.type === 'photo') {
            continue;
        }
        if (field.auto_fill_enforcer && isEnforcer.value) {
            newCustomFields[field.key] = authUser.value.user.name;
        } else if (field.type === 'checkbox') {
            newCustomFields[field.key] = false;
        } else {
            newCustomFields[field.key] = null;
        }
    }
    form.custom_fields = newCustomFields;

    // Reset photos
    const newPhotos: Record<string, File | null> = {};
    for (const field of newType.field_schema) {
        if (field.type === 'photo') {
            newPhotos[field.key] = null;
        }
    }
    form.photos = newPhotos;

    // Reset reporter fields
    form.source_type = null;
    form.reporter_name = null;
    form.reporter_phone = null;

    currentStep.value = 2;
    maxCompletedStep.value = Math.max(maxCompletedStep.value, 1);
});

function validateStep(step: number): Record<string, string> {
    const errors: Record<string, string> = {};

    if (step === stepMap.value.info) {
        if (!form.date) {
            errors.date = 'Date is required.';
        }
        if (!form.time) {
            errors.time = 'Time is required.';
        }
        if (!form.location) {
            errors.location = 'Location is required.';
        }
        if (!form.operator_id) {
            errors.operator_id = 'Assigned operator is required.';
        }
    }

    if (step === stepMap.value.details && hasDetailsStep.value) {
        for (const field of nonPhotoFields.value) {
            if (field.required && !form.custom_fields[field.key]) {
                errors['custom_fields.' + field.key] =
                    field.label + ' is required.';
            }
        }
    }

    if (step === stepMap.value.submit) {
        for (const slot of photoSlots.value) {
            if (slot.required && !form.photos[slot.key]) {
                errors['photos.' + slot.key] = slot.label + ' is required.';
            }
        }
    }

    return errors;
}

function nextStep(): void {
    const errors = validateStep(currentStep.value);
    stepErrors.value = errors;
    if (Object.keys(errors).length > 0) {
        return;
    }
    maxCompletedStep.value = Math.max(
        maxCompletedStep.value,
        currentStep.value,
    );
    currentStep.value++;
}

function prevStep(): void {
    if (currentStep.value > 1) {
        stepErrors.value = {};
        currentStep.value--;
    }
}

function goToStep(step: number): void {
    if (step <= maxCompletedStep.value + 1 && step >= 1) {
        stepErrors.value = {};
        currentStep.value = step;
    }
}

function submit(): void {
    form.post(storeDynamic.url(), {
        forceFormData: true,
    });
}

// Escape key handler
function handleKeydown(e: KeyboardEvent): void {
    if (e.key === 'Escape') {
        if (form.isDirty) {
            showDiscardDialog.value = true;
        } else {
            router.visit('/');
        }
    }
}

function handleDiscard(): void {
    showDiscardDialog.value = false;
    router.visit('/');
}

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);

    if (props.preselectedTypeSlug) {
        for (const cat of props.categories) {
            const found = cat.incident_types.find(
                (t) => t.slug === props.preselectedTypeSlug,
            );
            if (found) {
                handleTypeSelect(found);
                currentStep.value = 2;
                maxCompletedStep.value = 1;
                break;
            }
        }
    }
});
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <div>
        <FormStepper
            :current-step="currentStep"
            :steps="steps"
            @go-to-step="goToStep"
        />

        <!-- Error summary banner -->
        <div
            v-if="Object.keys(stepErrors).length > 0"
            class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3"
        >
            <p class="mb-1 text-sm font-medium text-red-800">
                Please fix the following errors:
            </p>
            <ul class="list-inside list-disc text-sm text-red-700">
                <li v-for="(msg, key) in stepErrors" :key="key">{{ msg }}</li>
            </ul>
        </div>

        <!-- Server-side error banner -->
        <div
            v-if="form.hasErrors"
            class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3"
        >
            <p class="mb-1 text-sm font-medium text-red-800">
                Submission errors:
            </p>
            <ul class="list-inside list-disc text-sm text-red-700">
                <li v-for="(msg, key) in form.errors" :key="key">{{ msg }}</li>
            </ul>
        </div>

        <Transition name="slide-fade" mode="out-in">
            <!-- Step 1: Type Selector -->
            <DynamicTypeSelector
                v-if="currentStep === stepMap.type"
                :key="1"
                :categories="categories"
                :selected-type-id="selectedType?.id ?? null"
                @select="handleTypeSelect"
            />

            <!-- Step 2: Info (shared fields replicated inline) -->
            <div v-else-if="currentStep === stepMap.info" :key="2">
                <div class="space-y-4">
                    <!-- Doc number and incident type display -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="doc_number"
                            label="Document Number"
                            model-value="Auto-generated on submit"
                            disabled
                            class="bg-gray-50"
                        />
                        <div>
                            <p class="text-sm font-medium">Incident Type</p>
                            <Badge variant="secondary" class="mt-1.5">
                                {{ selectedType?.name ?? '' }}
                            </Badge>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormDateInput
                            id="date"
                            label="Date"
                            required
                            :model-value="form.date"
                            :error="
                                stepErrors.date ?? form.errors.date ?? undefined
                            "
                            @update:model-value="form.date = $event"
                        />
                        <FormField
                            id="time"
                            label="Time"
                            required
                            placeholder="1430H"
                            :model-value="form.time"
                            :error="
                                stepErrors.time ?? form.errors.time ?? undefined
                            "
                            @update:model-value="form.time = $event"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField
                            id="location"
                            label="Location"
                            required
                            placeholder="Street, intersection, or landmark"
                            maxlength="255"
                            :model-value="form.location"
                            :error="
                                stepErrors.location ??
                                form.errors.location ??
                                undefined
                            "
                            @update:model-value="form.location = $event"
                        />
                        <FormSelect
                            id="barangay_id"
                            label="Barangay"
                            placeholder="Select barangay"
                            :options="barangayOptions"
                            :model-value="form.barangay_id ?? undefined"
                            :error="
                                stepErrors.barangay_id ??
                                form.errors.barangay_id ??
                                undefined
                            "
                            @update:model-value="form.barangay_id = $event"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormSelect
                            id="operator_id"
                            label="Assigned Operator"
                            required
                            placeholder="Select operator"
                            :options="operatorOptions"
                            :model-value="form.operator_id ?? undefined"
                            :error="
                                stepErrors.operator_id ??
                                form.errors.operator_id ??
                                undefined
                            "
                            @update:model-value="form.operator_id = $event"
                        />
                    </div>

                    <FormTextarea
                        id="notes"
                        label="Notes"
                        :rows="3"
                        maxlength="1000"
                        placeholder="Additional information (optional)"
                        :model-value="form.notes"
                        :error="
                            stepErrors.notes ?? form.errors.notes ?? undefined
                        "
                        @update:model-value="form.notes = $event"
                    />

                    <!-- Reporter Information (role-gated: operators/admins only) -->
                    <div v-if="!isEnforcer" class="mt-6 border-t pt-4">
                        <h4 class="mb-3 text-sm font-medium text-muted-foreground">
                            Reporter Information (Optional)
                        </h4>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <FormSelect
                                id="source_type"
                                label="Source Type"
                                placeholder="Select source"
                                :options="sourceTypeOptions"
                                :model-value="form.source_type ?? undefined"
                                :error="
                                    stepErrors.source_type ??
                                    form.errors.source_type ??
                                    undefined
                                "
                                @update:model-value="form.source_type = $event"
                            />
                            <FormField
                                id="reporter_name"
                                label="Reporter Name"
                                placeholder="Full name"
                                maxlength="100"
                                :model-value="form.reporter_name ?? ''"
                                :error="
                                    stepErrors.reporter_name ??
                                    form.errors.reporter_name ??
                                    undefined
                                "
                                @update:model-value="
                                    form.reporter_name = $event
                                "
                            />
                            <FormField
                                id="reporter_phone"
                                label="Reporter Phone"
                                placeholder="09XXXXXXXXX"
                                maxlength="20"
                                :model-value="form.reporter_phone ?? ''"
                                :error="
                                    stepErrors.reporter_phone ??
                                    form.errors.reporter_phone ??
                                    undefined
                                "
                                @update:model-value="
                                    form.reporter_phone = $event
                                "
                            />
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <Button variant="outline" type="button" @click="prevStep"
                        >Back</Button
                    >
                    <Button
                        type="button"
                        class="bg-blue-600 hover:bg-blue-700"
                        @click="nextStep"
                        >Next</Button
                    >
                </div>
            </div>

            <!-- Step 3: Details (dynamic custom fields, only if hasDetailsStep) -->
            <div
                v-else-if="
                    hasDetailsStep && currentStep === stepMap.details
                "
                :key="3"
            >
                <DynamicFields
                    :fields="nonPhotoFields"
                    :custom-fields="form.custom_fields"
                    :errors="{ ...stepErrors, ...form.errors }"
                    :type-name="selectedType?.name ?? ''"
                    @update:field="
                        (key: string, val: string | boolean | null) =>
                            (form.custom_fields[key] = val)
                    "
                />
                <div class="mt-6 flex justify-end gap-3">
                    <Button variant="outline" type="button" @click="prevStep"
                        >Back</Button
                    >
                    <Button
                        type="button"
                        class="bg-blue-600 hover:bg-blue-700"
                        @click="nextStep"
                        >Next</Button
                    >
                </div>
            </div>

            <!-- Submit step: Photos (if any) + Review + Submit -->
            <div
                v-else-if="currentStep === stepMap.submit"
                :key="4"
            >
                <!-- Photo section (only if photo fields exist) -->
                <div v-if="photoSlots.length > 0" class="mb-6">
                    <PhotoStep :form="form" :photo-slots="photoSlots" />
                </div>

                <!-- Review section -->
                <DynamicFormReview
                    :form="form"
                    :operators="operators"
                    :barangays="barangays"
                    :selected-type="selectedType"
                    :photo-slots="photoSlots"
                    :is-enforcer="isEnforcer"
                    :source-type-options="sourceTypeOptions"
                    :has-details-step="hasDetailsStep"
                    @edit="goToStep"
                />

                <div class="mt-6 flex justify-end gap-3">
                    <Button variant="outline" type="button" @click="prevStep"
                        >Back</Button
                    >
                    <Button
                        type="button"
                        class="bg-blue-600 hover:bg-blue-700"
                        :disabled="form.processing"
                        @click="submit"
                    >
                        {{
                            form.processing ? 'Saving...' : 'Submit Incident'
                        }}
                    </Button>
                </div>
            </div>
        </Transition>

        <ConfirmDialog
            :open="showDiscardDialog"
            title="Discard changes?"
            message="You have unsaved changes. Are you sure you want to leave?"
            confirm-label="Discard"
            cancel-label="Keep editing"
            variant="destructive"
            @update:open="showDiscardDialog = $event"
            @confirm="handleDiscard"
            @cancel="showDiscardDialog = false"
        />
    </div>
</template>

<style scoped>
.slide-fade-enter-active,
.slide-fade-leave-active {
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}
.slide-fade-enter-from {
    opacity: 0;
    transform: translateX(16px);
}
.slide-fade-leave-to {
    opacity: 0;
    transform: translateX(-16px);
}
</style>
