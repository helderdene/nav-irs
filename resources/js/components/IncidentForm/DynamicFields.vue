<script setup lang="ts">
import DynamicFieldRenderer from './DynamicFieldRenderer.vue';
import type { FieldSchemaEntry } from './types';

type Props = {
    fields: FieldSchemaEntry[];
    customFields: Record<string, string | boolean | null>;
    errors: Record<string, string>;
    typeName: string;
};

defineProps<Props>();

defineEmits<{
    (e: 'update:field', key: string, value: string | boolean | null): void;
}>();
</script>

<template>
    <div>
        <h3 class="mb-1 text-lg font-semibold text-foreground">
            {{ typeName }} Details
        </h3>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div
                v-for="field in fields"
                :key="field.key"
                :class="field.type === 'textarea' ? 'sm:col-span-2' : ''"
            >
                <DynamicFieldRenderer
                    :field="field"
                    :model-value="customFields[field.key] ?? null"
                    :error="errors['custom_fields.' + field.key]"
                    @update:model-value="
                        $emit('update:field', field.key, $event)
                    "
                />
            </div>
        </div>
    </div>
</template>
