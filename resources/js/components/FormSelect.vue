<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';

type Props = {
    id: string;
    label: string;
    error?: string;
    required?: boolean;
    options: { value: string; label: string }[];
    placeholder?: string;
    modelValue?: string;
};

const props = withDefaults(defineProps<Props>(), {
    placeholder: 'Select an option',
});

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();
</script>

<template>
    <div>
        <Label :for="id">
            {{ label }}
            <span v-if="required" class="ml-0.5 text-red-500">*</span>
        </Label>
        <Select
            :model-value="modelValue"
            @update:model-value="emit('update:modelValue', $event)"
        >
            <SelectTrigger
                :id="id"
                :class="
                    cn(
                        'mt-1 w-full',
                        props.error &&
                            'border-red-500 focus-visible:ring-red-500',
                    )
                "
            >
                <SelectValue :placeholder="placeholder" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem
                    v-for="option in options"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </SelectItem>
            </SelectContent>
        </Select>
        <InputError :message="error" class="mt-1" />
    </div>
</template>
