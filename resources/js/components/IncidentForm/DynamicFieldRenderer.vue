<script setup lang="ts">
import { computed } from 'vue';
import FormCombobox from '@/components/FormCombobox.vue';
import FormDateInput from '@/components/FormDateInput.vue';
import FormField from '@/components/FormField.vue';
import FormSelect from '@/components/FormSelect.vue';
import FormTextarea from '@/components/FormTextarea.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { FieldSchemaEntry } from './types';

type Props = {
    field: FieldSchemaEntry;
    modelValue: string | boolean | null;
    error?: string;
};

const props = defineProps<Props>();

defineEmits<{
    (e: 'update:modelValue', value: string | boolean | null): void;
}>();

const mappedOptions = computed(() =>
    (props.field.options ?? []).map((o) => ({ value: o, label: o })),
);
</script>

<template>
    <!-- text -->
    <FormField
        v-if="field.type === 'text'"
        :id="field.key"
        :label="field.label"
        :required="field.required"
        type="text"
        :model-value="(modelValue as string) ?? ''"
        :error="error"
        @update:model-value="$emit('update:modelValue', $event)"
    />

    <!-- number -->
    <FormField
        v-else-if="field.type === 'number'"
        :id="field.key"
        :label="field.label"
        :required="field.required"
        type="number"
        :model-value="(modelValue as string) ?? ''"
        :error="error"
        @update:model-value="$emit('update:modelValue', $event)"
    />

    <!-- textarea -->
    <FormTextarea
        v-else-if="field.type === 'textarea'"
        :id="field.key"
        :label="field.label"
        :required="field.required"
        :rows="3"
        :model-value="(modelValue as string) ?? ''"
        :error="error"
        @update:model-value="$emit('update:modelValue', $event)"
    />

    <!-- select -->
    <FormSelect
        v-else-if="field.type === 'select'"
        :id="field.key"
        :label="field.label"
        :required="field.required"
        :options="mappedOptions"
        :model-value="(modelValue as string) ?? undefined"
        :error="error"
        @update:model-value="$emit('update:modelValue', $event)"
    />

    <!-- combobox -->
    <FormCombobox
        v-else-if="field.type === 'combobox'"
        :id="field.key"
        :label="field.label"
        :required="field.required"
        :options="field.options ?? []"
        :allow-custom="field.allow_custom ?? false"
        :model-value="(modelValue as string) ?? ''"
        :error="error"
        @update:model-value="$emit('update:modelValue', $event)"
    />

    <!-- date -->
    <FormDateInput
        v-else-if="field.type === 'date'"
        :id="field.key"
        :label="field.label"
        :required="field.required"
        :model-value="(modelValue as string) ?? ''"
        :error="error"
        @update:model-value="$emit('update:modelValue', $event)"
    />

    <!-- checkbox -->
    <div v-else-if="field.type === 'checkbox'" class="flex items-center gap-2">
        <Checkbox
            :id="field.key"
            :model-value="Boolean(modelValue)"
            @update:model-value="$emit('update:modelValue', Boolean($event))"
        />
        <Label :for="field.key">{{ field.label }}</Label>
    </div>
</template>
