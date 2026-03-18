<script setup lang="ts">
import { Check, ChevronsUpDown } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

type Props = {
    id: string;
    label: string;
    error?: string;
    required?: boolean;
    options: string[];
    placeholder?: string;
    modelValue?: string;
    allowCustom?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    placeholder: 'Search...',
});

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const open = ref(false);
const searchTerm = ref('');
const inputRef = ref<HTMLInputElement | null>(null);

const filteredOptions = computed(() => {
    const term = searchTerm.value.toLowerCase();
    if (!term) return props.options;
    return props.options.filter((opt) => opt.toLowerCase().includes(term));
});

function handleSelect(value: string): void {
    emit('update:modelValue', value);
    open.value = false;
    searchTerm.value = '';
}

function handleFocus(): void {
    open.value = true;
}

function handleBlur(): void {
    // Delay to allow click on option to register
    setTimeout(() => {
        if (props.allowCustom && searchTerm.value.trim()) {
            emit('update:modelValue', searchTerm.value.trim());
        }
        open.value = false;
        searchTerm.value = '';
    }, 200);
}

function toggleOpen(): void {
    open.value = !open.value;
    if (open.value) {
        inputRef.value?.focus();
    }
}
</script>

<template>
    <div>
        <Label :for="id">
            {{ label }}
            <span v-if="required" class="ml-0.5 text-red-500">*</span>
        </Label>
        <div class="relative mt-1">
            <div
                :class="
                    cn(
                        'flex h-9 w-full items-center rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors',
                        error && 'border-red-500 focus-within:ring-red-500',
                        open && 'ring-1 ring-ring',
                    )
                "
            >
                <input
                    :id="id"
                    ref="inputRef"
                    v-model="searchTerm"
                    type="text"
                    autocomplete="off"
                    :placeholder="modelValue || placeholder"
                    :class="
                        cn(
                            'h-full w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground',
                            modelValue &&
                                !open &&
                                !searchTerm &&
                                'placeholder:text-foreground',
                        )
                    "
                    @focus="handleFocus"
                    @blur="handleBlur"
                />
                <button
                    type="button"
                    tabindex="-1"
                    class="shrink-0"
                    @mousedown.prevent="toggleOpen"
                >
                    <ChevronsUpDown class="size-4 opacity-50" />
                </button>
            </div>

            <div
                v-show="open"
                class="absolute top-full left-0 z-50 mt-1 max-h-52 w-full overflow-auto rounded-md border bg-white p-1 shadow-md"
            >
                <div
                    v-if="filteredOptions.length === 0"
                    class="px-2 py-4 text-center text-sm text-muted-foreground"
                >
                    {{ allowCustom ? 'Type a value and press Tab to confirm' : 'No results found' }}
                </div>
                <button
                    v-for="option in filteredOptions"
                    :key="option"
                    type="button"
                    class="relative flex w-full cursor-pointer items-center rounded-sm px-2 py-1.5 text-left text-sm outline-none select-none hover:bg-accent hover:text-accent-foreground"
                    @mousedown.prevent="handleSelect(option)"
                >
                    <Check
                        :class="
                            cn(
                                'mr-2 size-4 shrink-0',
                                modelValue === option
                                    ? 'opacity-100'
                                    : 'opacity-0',
                            )
                        "
                    />
                    {{ option }}
                </button>
            </div>
        </div>
        <InputError :message="error" class="mt-1" />
    </div>
</template>
