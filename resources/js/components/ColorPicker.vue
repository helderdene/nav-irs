<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import { Check } from 'lucide-vue-next';
import { computed } from 'vue';

type ColorOption = {
    key: string;
    bg500: string;
    bg100: string;
    text700: string;
};

type Props = {
    modelValue?: string;
    error?: string;
};

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const colors: ColorOption[] = [
    { key: 'red', bg500: 'bg-red-500', bg100: 'bg-red-100', text700: 'text-red-700' },
    { key: 'orange', bg500: 'bg-orange-500', bg100: 'bg-orange-100', text700: 'text-orange-700' },
    { key: 'amber', bg500: 'bg-amber-500', bg100: 'bg-amber-100', text700: 'text-amber-700' },
    { key: 'yellow', bg500: 'bg-yellow-500', bg100: 'bg-yellow-100', text700: 'text-yellow-700' },
    { key: 'green', bg500: 'bg-green-500', bg100: 'bg-green-100', text700: 'text-green-700' },
    { key: 'emerald', bg500: 'bg-emerald-500', bg100: 'bg-emerald-100', text700: 'text-emerald-700' },
    { key: 'sky', bg500: 'bg-sky-500', bg100: 'bg-sky-100', text700: 'text-sky-700' },
    { key: 'blue', bg500: 'bg-blue-500', bg100: 'bg-blue-100', text700: 'text-blue-700' },
    { key: 'purple', bg500: 'bg-purple-500', bg100: 'bg-purple-100', text700: 'text-purple-700' },
    { key: 'rose', bg500: 'bg-rose-500', bg100: 'bg-rose-100', text700: 'text-rose-700' },
    { key: 'slate', bg500: 'bg-slate-500', bg100: 'bg-slate-100', text700: 'text-slate-700' },
    { key: 'gray', bg500: 'bg-gray-500', bg100: 'bg-gray-100', text700: 'text-gray-700' },
];

const selectedColor = computed(() => {
    return colors.find((c) => c.key === props.modelValue);
});

function selectColor(colorKey: string) {
    emit('update:modelValue', colorKey);
}
</script>

<template>
    <div>
        <Label>
            Color
            <span class="ml-0.5 text-red-500">*</span>
        </Label>
        <div class="mt-2 grid grid-cols-6 gap-2" role="radiogroup">
            <button
                v-for="color in colors"
                :key="color.key"
                type="button"
                role="radio"
                :aria-checked="modelValue === color.key"
                :aria-label="color.key"
                class="relative size-8 cursor-pointer rounded-full ring-2 ring-offset-2 transition-all"
                :class="[
                    color.bg500,
                    modelValue === color.key
                        ? 'ring-primary'
                        : 'ring-transparent',
                ]"
                @click="selectColor(color.key)"
            >
                <Check
                    v-if="modelValue === color.key"
                    :size="14"
                    class="absolute inset-0 m-auto text-white"
                />
            </button>
        </div>
        <div
            v-if="selectedColor"
            class="mt-3 rounded-lg px-4 py-2"
            :class="[selectedColor.bg100, selectedColor.text700]"
        >
            Sample Category
        </div>
        <InputError :message="error" class="mt-1" />
    </div>
</template>
