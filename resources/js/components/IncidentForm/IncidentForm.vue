<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { Button } from '@/components/ui/button';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { store } from '@/actions/App/Http/Controllers/IncidentController';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

import FormStepper from './FormStepper.vue';
import TypeSelector from './TypeSelector.vue';
import SharedFields from './SharedFields.vue';
import PhotoStep from './PhotoStep.vue';
import FormReview from './FormReview.vue';
import type { IncidentFormData, PhotoSlotDef, TypeConfigEntry } from './types';

import RequestFields from './TypeFields/RequestFields.vue';
import ViolationOvrFields from './TypeFields/ViolationOvrFields.vue';
import ViolationNoOvrFields from './TypeFields/ViolationNoOvrFields.vue';
import AccidentFields from './TypeFields/AccidentFields.vue';
import ApprehensionFields from './TypeFields/ApprehensionFields.vue';
import WasteFields from './TypeFields/WasteFields.vue';
import ElectricalFields from './TypeFields/ElectricalFields.vue';

type Props = {
    operators: { id: number; name: string; team: string }[];
    barangays: { id: number; name: string }[];
    docNumbers: Record<string, string>;
    allowedTypes: string[];
    caseTypes: string[];
    enforcerNames: string[];
    sourceTypeOptions: { value: string; label: string }[];
};

const props = defineProps<Props>();

const page = usePage();
const authUser = computed(() => page.props.auth as { user: { name: string }; roles: string[] });
const isEnforcer = computed(() => authUser.value.roles.includes('enforcer'));
const isAdmin = computed(() => authUser.value.roles.includes('admin'));
const enforcerNames = computed(() => props.enforcerNames);

const currentStep = ref(1);
const selectedType = ref<string | null>(null);
const stepErrors = ref<Record<string, string>>({});
const showDiscardDialog = ref(false);

const form = useForm<IncidentFormData>({
    incident_type: null,
    doc_number: null,
    date: new Date().toISOString().slice(0, 10),
    time: '',
    location: '',
    barangay_id: null,
    operator_id: null,
    notes: '',
    case_type: null,
    case_type_other: null,
    requesting_party: null,
    result: 'PENDING',
    violation_type: null,
    vehicle_type: null,
    plate_number: null,
    has_ovr: null,
    ctpmo_name: null,
    ovr_number: null,
    action_taken: null,
    outcome: null,
    party_type: null,
    vehicles: null,
    ticket_number: null,
    cleanup_datetime: null,
    cenro_notes: null,
    photo_scene: null,
    photo_before: null,
    photo_after: null,
    photo_ovr: null,
    source_type: null,
    reporter_name: null,
    reporter_phone: null,
});

const typeConfig: Record<string, TypeConfigEntry> = {
    'request': { label: 'CCTV Request', suffix: '', hasOvr: null, step3Label: 'Case Details', submitLabel: 'Save Request' },
    'vio-ovr': { label: 'Violation w/ OVR', suffix: '-A', hasOvr: true, step3Label: 'Violation Details', submitLabel: 'Log Violation' },
    'vio-no-ovr': { label: 'Violation w/o OVR', suffix: '', hasOvr: false, step3Label: 'Violation Details', submitLabel: 'Log Violation' },
    'accident': { label: 'Accident', suffix: '-MA', hasOvr: null, step3Label: 'Accident Details', submitLabel: 'Log Accident' },
    'apprehension': { label: 'Apprehension', suffix: '-R', hasOvr: null, step3Label: 'Apprehension Details', submitLabel: 'Log Apprehension' },
    'waste': { label: 'Waste Disposal', suffix: '', hasOvr: null, step3Label: 'Disposal Details', submitLabel: 'Log Waste Incident' },
    'electrical': { label: 'Electrical', suffix: '-E', hasOvr: null, step3Label: 'Incident Details', submitLabel: 'Log Electrical Incident' },
};

const currentConfig = computed(() =>
    selectedType.value ? typeConfig[selectedType.value] : null,
);

const submitLabel = computed(() =>
    currentConfig.value?.submitLabel ?? 'Submit',
);

const photoSlots = computed((): PhotoSlotDef[] => {
    const slots: Record<string, PhotoSlotDef[]> = {
        'request': [{ key: 'photo_scene', label: 'Scene Photo' }],
        'vio-ovr': [{ key: 'photo_before', label: 'Photo Before' }, { key: 'photo_after', label: 'Photo After' }, { key: 'photo_ovr', label: 'OVR Photo' }],
        'vio-no-ovr': [{ key: 'photo_before', label: 'Photo Before' }, { key: 'photo_after', label: 'Photo After' }],
        'accident': [{ key: 'photo_scene', label: 'Scene Photo' }],
        'apprehension': [{ key: 'photo_scene', label: 'Scene Photo' }, { key: 'photo_ovr', label: 'OVR Photo' }],
        'waste': [{ key: 'photo_before', label: 'Photo Before', required: true }, { key: 'photo_after', label: 'Photo After', required: true }],
        'electrical': [{ key: 'photo_scene', label: 'Incident Photo' }],
    };
    return slots[selectedType.value ?? ''] ?? [];
});

// Track the maximum completed step for goToStep
const maxCompletedStep = ref(0);

watch(selectedType, (newType) => {
    if (!newType) {
        return;
    }
    form.incident_type = newType;
    form.doc_number = props.docNumbers[newType] ?? null;
    form.has_ovr = typeConfig[newType].hasOvr;
    clearTypeFields();
    currentStep.value = 2;
    maxCompletedStep.value = Math.max(maxCompletedStep.value, 1);
});

function clearTypeFields(): void {
    form.case_type = null;
    form.case_type_other = null;
    form.requesting_party = null;
    form.result = 'PENDING';
    form.violation_type = null;
    form.vehicle_type = null;
    form.plate_number = null;
    form.ctpmo_name = isEnforcer.value ? authUser.value.user.name : null;
    form.ovr_number = null;
    form.action_taken = null;
    form.outcome = null;
    form.party_type = null;
    form.vehicles = null;
    form.ticket_number = null;
    form.cleanup_datetime = null;
    form.cenro_notes = null;
    form.photo_scene = null;
    form.photo_before = null;
    form.photo_after = null;
    form.photo_ovr = null;
    form.source_type = null;
    form.reporter_name = null;
    form.reporter_phone = null;
}

function validateStep(step: number): Record<string, string> {
    const errors: Record<string, string> = {};

    if (step === 2) {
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

    if (step === 3 && selectedType.value) {
        const type = selectedType.value;
        if (type === 'request' && !form.case_type) {
            errors.case_type = 'Case type is required.';
        }
        if ((type === 'vio-ovr' || type === 'vio-no-ovr' || type === 'apprehension') && !form.violation_type) {
            errors.violation_type = 'Violation type is required.';
        }
        if (type === 'vio-ovr' && !form.ovr_number) {
            errors.ovr_number = 'OVR / Citation Number is required.';
        }
        if (type === 'vio-no-ovr') {
            if (!form.action_taken) {
                errors.action_taken = 'Action taken is required.';
            }
            if (!form.outcome) {
                errors.outcome = 'Outcome is required.';
            }
        }
        if (type === 'accident') {
            if (!form.party_type) {
                errors.party_type = 'Party type is required.';
            }
            if (!form.vehicles) {
                errors.vehicles = 'Vehicles involved is required.';
            }
        }
        if (type === 'apprehension') {
            if (!form.plate_number) {
                errors.plate_number = 'Plate number is required.';
            }
            if (!form.ctpmo_name) {
                errors.ctpmo_name = 'Apprehending officer is required.';
            }
            if (!form.ovr_number) {
                errors.ovr_number = 'NV-Series OVR Number is required.';
            }
        }
        if ((type === 'waste' || type === 'electrical') && !form.action_taken) {
            errors.action_taken = 'Action taken is required.';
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
    maxCompletedStep.value = Math.max(maxCompletedStep.value, currentStep.value);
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
    form.post(store.url(), {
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

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <div>
        <FormStepper
            :current-step="currentStep"
            :step3-label="currentConfig?.step3Label"
            @go-to-step="goToStep"
        />

        <!-- Error summary banner -->
        <div
            v-if="Object.keys(stepErrors).length > 0"
            class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3"
        >
            <p class="mb-1 text-sm font-medium text-red-800">Please fix the following errors:</p>
            <ul class="list-inside list-disc text-sm text-red-700">
                <li v-for="(msg, key) in stepErrors" :key="key">{{ msg }}</li>
            </ul>
        </div>

        <!-- Server-side error banner -->
        <div
            v-if="form.hasErrors"
            class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3"
        >
            <p class="mb-1 text-sm font-medium text-red-800">Submission errors:</p>
            <ul class="list-inside list-disc text-sm text-red-700">
                <li v-for="(msg, key) in form.errors" :key="key">{{ msg }}</li>
            </ul>
        </div>

        <Transition name="slide-fade" mode="out-in">
            <!-- Step 1: Type Selector -->
            <TypeSelector
                v-if="currentStep === 1"
                :key="1"
                :allowed-types="allowedTypes"
                :selected-type="selectedType"
                @select="(t: string) => (selectedType = t)"
            />

            <!-- Step 2: Shared Fields -->
            <div v-else-if="currentStep === 2" :key="2">
                <SharedFields
                    :form="form"
                    :operators="operators"
                    :barangays="barangays"
                    :errors="{ ...stepErrors, ...form.errors }"
                    :is-enforcer="isEnforcer"
                    :source-type-options="sourceTypeOptions"
                />
                <div class="mt-6 flex justify-end gap-3">
                    <Button variant="outline" type="button" @click="prevStep">Back</Button>
                    <Button type="button" class="bg-blue-600 hover:bg-blue-700" @click="nextStep">Next</Button>
                </div>
            </div>

            <!-- Step 3: Type-Specific Fields -->
            <div v-else-if="currentStep === 3" :key="3">
                <RequestFields v-if="selectedType === 'request'" :form="form" :case-types="caseTypes" :errors="{ ...stepErrors, ...form.errors }" />
                <ViolationOvrFields v-else-if="selectedType === 'vio-ovr'" :form="form" :errors="{ ...stepErrors, ...form.errors }" :is-admin="isAdmin" :enforcer-names="enforcerNames" />
                <ViolationNoOvrFields v-else-if="selectedType === 'vio-no-ovr'" :form="form" :errors="{ ...stepErrors, ...form.errors }" />
                <AccidentFields v-else-if="selectedType === 'accident'" :form="form" :errors="{ ...stepErrors, ...form.errors }" />
                <ApprehensionFields v-else-if="selectedType === 'apprehension'" :form="form" :errors="{ ...stepErrors, ...form.errors }" :is-admin="isAdmin" :enforcer-names="enforcerNames" />
                <WasteFields v-else-if="selectedType === 'waste'" :form="form" :errors="{ ...stepErrors, ...form.errors }" />
                <ElectricalFields v-else-if="selectedType === 'electrical'" :form="form" :errors="{ ...stepErrors, ...form.errors }" />
                <div class="mt-6 flex justify-end gap-3">
                    <Button variant="outline" type="button" @click="prevStep">Back</Button>
                    <Button type="button" class="bg-blue-600 hover:bg-blue-700" @click="nextStep">Next</Button>
                </div>
            </div>

            <!-- Step 4: Photos -->
            <div v-else-if="currentStep === 4" :key="4">
                <PhotoStep :form="form" :selected-type="selectedType" :photo-slots="photoSlots" />
                <div class="mt-6 flex justify-end gap-3">
                    <Button variant="outline" type="button" @click="prevStep">Back</Button>
                    <Button type="button" class="bg-blue-600 hover:bg-blue-700" @click="nextStep">Next</Button>
                </div>
            </div>

            <!-- Step 5: Review & Submit -->
            <div v-else-if="currentStep === 5" :key="5">
                <FormReview
                    :form="form"
                    :operators="operators"
                    :barangays="barangays"
                    :selected-type="selectedType"
                    :type-config="currentConfig"
                    :photo-slots="photoSlots"
                    :is-enforcer="isEnforcer"
                    :source-type-options="sourceTypeOptions"
                    @edit="goToStep"
                />
                <div class="mt-6 flex justify-end gap-3">
                    <Button variant="outline" type="button" @click="prevStep">Back</Button>
                    <Button
                        type="button"
                        class="bg-blue-600 hover:bg-blue-700"
                        :disabled="form.processing"
                        @click="submit"
                    >
                        {{ form.processing ? 'Saving...' : submitLabel }}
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
