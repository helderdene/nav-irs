<script setup lang="ts">
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';
import type { InertiaForm } from '@inertiajs/vue3';
import type { IncidentFormData } from '../types';

type Props = {
    form: InertiaForm<IncidentFormData>;
    errors?: Record<string, string>;
};

withDefaults(defineProps<Props>(), {
    errors: () => ({}),
});

const partyTypeOptions = [
    { value: 'Individual', label: 'Individual' },
    { value: 'Pedestrian', label: 'Pedestrian' },
    { value: 'Passenger', label: 'Passenger' },
];
</script>

<template>
    <div class="space-y-4">
        <h3 class="text-lg font-semibold text-foreground">Accident Details</h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <FormSelect
                id="party_type"
                label="Party Type"
                required
                placeholder="Select party type"
                :options="partyTypeOptions"
                :model-value="(form.party_type as string) ?? undefined"
                :error="errors?.party_type"
                @update:model-value="form.party_type = $event"
            />
            <FormField
                id="vehicles"
                label="Vehicles Involved"
                required
                placeholder="e.g., 2 Single Motor, MC vs Pedestrian"
                :model-value="(form.vehicles as string) ?? ''"
                :error="errors?.vehicles"
                @update:model-value="form.vehicles = $event"
            />
        </div>
    </div>
</template>
