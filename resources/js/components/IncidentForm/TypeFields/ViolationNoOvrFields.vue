<script setup lang="ts">
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';
import FormTextarea from '@/components/FormTextarea.vue';
import type { InertiaForm } from '@inertiajs/vue3';
import type { IncidentFormData } from '../types';

type Props = {
    form: InertiaForm<IncidentFormData>;
    errors?: Record<string, string>;
};

withDefaults(defineProps<Props>(), {
    errors: () => ({}),
});

const violationTypes = [
    'Back Ride No Helmet', 'Substandard Helmet', 'No Helmet', 'No Helmet and No License',
    'Disregarding Traffic Sign (DTS)', 'Illegal Parking', 'Double Parking',
    'One Way Violation', 'Counterflow', 'Obstruction', 'No Sticker', 'Expired Sticker',
    'No License', 'Illegal Truck Ban', 'Illegal Passenger Boarding', 'No Entry',
    'Trespassing', 'Reckless Driving', 'Unattended Vehicle', 'Illegal Vendor', 'Other',
];

const vehicleTypes = [
    'Single Motor', 'Private Vehicle (Car)', 'Private Vehicle (SUV/Van)', 'Tricycle',
    'E-Trike', 'Pedicab', 'L300 / Multicab', 'Truck', 'PUV / Bus', 'Bicycle', 'E-Bike', 'Other',
];

const violationTypeOptions = violationTypes.map((v) => ({ value: v, label: v }));
const vehicleTypeOptions = vehicleTypes.map((v) => ({ value: v, label: v }));

const outcomeOptions = [
    { value: 'Resolved', label: 'Napaalis / Resolved' },
    { value: 'Unresolved', label: 'Hindi napaalis / Unresolved' },
    { value: 'Pending', label: 'Pending follow-up' },
];
</script>

<template>
    <div class="space-y-4">
        <h3 class="text-lg font-semibold text-foreground">Violation Details</h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <FormSelect
                id="violation_type"
                label="Violation Type"
                required
                placeholder="Select violation type"
                :options="violationTypeOptions"
                :model-value="(form.violation_type as string) ?? undefined"
                :error="errors?.violation_type"
                @update:model-value="form.violation_type = $event"
            />
            <FormSelect
                id="vehicle_type"
                label="Vehicle Type"
                placeholder="Select vehicle type"
                :options="vehicleTypeOptions"
                :model-value="(form.vehicle_type as string) ?? undefined"
                :error="errors?.vehicle_type"
                @update:model-value="form.vehicle_type = $event"
            />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <FormField
                id="plate_number"
                label="Plate Number"
                placeholder="ABC 1234"
                :model-value="(form.plate_number as string) ?? ''"
                :error="errors?.plate_number"
                @update:model-value="form.plate_number = ($event as string).toUpperCase()"
            />
            <FormSelect
                id="outcome"
                label="Outcome"
                required
                placeholder="Select outcome"
                :options="outcomeOptions"
                :model-value="(form.outcome as string) ?? undefined"
                :error="errors?.outcome"
                @update:model-value="form.outcome = $event"
            />
        </div>

        <FormTextarea
            id="action_taken"
            label="Action Taken"
            required
            :rows="3"
            placeholder="Describe action taken on-site"
            :model-value="(form.action_taken as string) ?? ''"
            :error="errors?.action_taken"
            @update:model-value="form.action_taken = $event"
        />
    </div>
</template>
