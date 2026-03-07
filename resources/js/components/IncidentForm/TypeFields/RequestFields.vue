<script setup lang="ts">
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';
import type { InertiaForm } from '@inertiajs/vue3';
import type { IncidentFormData } from '../types';

type Props = {
    form: InertiaForm<IncidentFormData>;
    caseTypes: string[];
    errors?: Record<string, string>;
};

const props = withDefaults(defineProps<Props>(), {
    errors: () => ({}),
});

const caseTypeOptions = props.caseTypes.map((ct) => ({
    value: ct,
    label: ct,
}));

const resultOptions = [
    { value: 'POSITIVE', label: 'POSITIVE' },
    { value: 'NEGATIVE', label: 'NEGATIVE' },
    { value: 'PENDING', label: 'PENDING' },
];
</script>

<template>
    <div class="space-y-4">
        <h3 class="text-lg font-semibold text-foreground">Case Details</h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <FormSelect
                id="case_type"
                label="Case Type"
                required
                placeholder="Select case type"
                :options="caseTypeOptions"
                :model-value="form.case_type ?? undefined"
                :error="errors?.case_type"
                @update:model-value="form.case_type = $event"
            />
            <FormField
                v-if="form.case_type === 'Other'"
                id="case_type_other"
                label="Case Type (Other)"
                placeholder="Specify case type"
                :model-value="form.case_type_other ?? ''"
                :error="errors?.case_type_other"
                @update:model-value="form.case_type_other = $event"
            />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <FormField
                id="requesting_party"
                label="Received By (MO)"
                placeholder="Officer or unit name"
                :model-value="form.requesting_party ?? ''"
                :error="errors?.requesting_party"
                @update:model-value="form.requesting_party = $event"
            />
            <FormSelect
                id="result"
                label="Result"
                placeholder="Select result"
                :options="resultOptions"
                :model-value="form.result ?? undefined"
                :error="errors?.result"
                @update:model-value="form.result = $event"
            />
        </div>
    </div>
</template>
