<script setup lang="ts">
import FormDateInput from '@/components/FormDateInput.vue';
import FormField from '@/components/FormField.vue';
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
        <h3 class="text-lg font-semibold text-foreground">Disposal Details</h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <FormField
                id="ticket_number"
                label="CENRO Ticket No."
                placeholder="Ticket number"
                :model-value="(form.ticket_number as string) ?? ''"
                :error="errors?.ticket_number"
                @update:model-value="form.ticket_number = $event"
            />
            <FormDateInput
                id="cleanup_datetime"
                label="Cleanup Date/Time"
                :model-value="(form.cleanup_datetime as string) ?? ''"
                :error="errors?.cleanup_datetime"
                @update:model-value="form.cleanup_datetime = $event"
            />
        </div>

        <FormTextarea
            id="action_taken"
            label="Action Taken"
            required
            :rows="3"
            placeholder="What coordination was done"
            :model-value="(form.action_taken as string) ?? ''"
            :error="errors?.action_taken"
            @update:model-value="form.action_taken = $event"
        />

        <FormTextarea
            id="cenro_notes"
            label="CENRO Notes"
            :rows="3"
            placeholder="Additional CENRO notes (optional)"
            :model-value="(form.cenro_notes as string) ?? ''"
            :error="errors?.cenro_notes"
            @update:model-value="form.cenro_notes = $event"
        />
    </div>
</template>
