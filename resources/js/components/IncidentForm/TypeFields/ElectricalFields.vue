<script setup lang="ts">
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
</script>

<template>
    <div class="space-y-4">
        <h3 class="text-lg font-semibold text-foreground">Incident Details</h3>

        <FormTextarea
            id="action_taken"
            label="Action Taken / Response"
            required
            :rows="4"
            placeholder="Describe response, agency referred, resolution"
            :model-value="(form.action_taken as string) ?? ''"
            :error="errors?.action_taken"
            @update:model-value="form.action_taken = $event"
        />
    </div>
</template>
