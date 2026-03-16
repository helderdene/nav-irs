<script setup lang="ts">
import FormDateInput from '@/components/FormDateInput.vue';
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';
import FormTextarea from '@/components/FormTextarea.vue';
import { Badge } from '@/components/ui/badge';
import type { InertiaForm } from '@inertiajs/vue3';
import type { IncidentFormData } from './types';

type Props = {
    form: InertiaForm<IncidentFormData>;
    operators: { id: number; name: string; team: string }[];
    barangays: { id: number; name: string }[];
    errors?: Record<string, string>;
    isEnforcer: boolean;
    sourceTypeOptions: { value: string; label: string }[];
};

const props = withDefaults(defineProps<Props>(), {
    errors: () => ({}),
});

const operatorOptions = props.operators.map((op) => ({
    value: String(op.id),
    label: `${op.name} (${op.team})`,
}));

const barangayOptions = props.barangays.map((b) => ({
    value: String(b.id),
    label: b.name,
}));
</script>

<template>
    <div class="space-y-4">
        <!-- Doc number and incident type display -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <FormField
                id="doc_number"
                label="Document Number"
                :model-value="form.doc_number ?? ''"
                disabled
                class="bg-gray-50"
            />
            <div>
                <p class="text-sm font-medium">Incident Type</p>
                <Badge variant="secondary" class="mt-1.5">
                    {{ form.incident_type }}
                </Badge>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <FormDateInput
                id="date"
                label="Date"
                required
                :model-value="form.date"
                :error="errors?.date"
                @update:model-value="form.date = $event"
            />
            <FormField
                id="time"
                label="Time"
                required
                placeholder="1430H"
                :model-value="form.time"
                :error="errors?.time"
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
                :error="errors?.location"
                @update:model-value="form.location = $event"
            />
            <FormSelect
                id="barangay_id"
                label="Barangay"
                placeholder="Select barangay"
                :options="barangayOptions"
                :model-value="form.barangay_id ?? undefined"
                :error="errors?.barangay_id"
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
                :error="errors?.operator_id"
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
            :error="errors?.notes"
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
                    :error="errors?.source_type"
                    @update:model-value="form.source_type = $event"
                />
                <FormField
                    id="reporter_name"
                    label="Reporter Name"
                    placeholder="Full name"
                    maxlength="100"
                    :model-value="form.reporter_name ?? ''"
                    :error="errors?.reporter_name"
                    @update:model-value="form.reporter_name = $event"
                />
                <FormField
                    id="reporter_phone"
                    label="Reporter Phone"
                    placeholder="09XXXXXXXXX"
                    maxlength="20"
                    :model-value="form.reporter_phone ?? ''"
                    :error="errors?.reporter_phone"
                    @update:model-value="form.reporter_phone = $event"
                />
            </div>
        </div>
    </div>
</template>
