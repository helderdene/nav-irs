<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { ChevronsUpDown } from 'lucide-vue-next';
import * as icons from 'lucide-vue-next';
import { computed, ref } from 'vue';

type Props = {
    modelValue?: string;
    error?: string;
};

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const open = ref(false);
const search = ref('');

const curatedIcons = [
    'Shield',
    'Leaf',
    'Headset',
    'Car',
    'AlertTriangle',
    'Trash2',
    'Zap',
    'Camera',
    'FileText',
    'MapPin',
    'Siren',
    'Flame',
    'Building2',
    'Users',
    'Phone',
    'Eye',
    'Clock',
    'Flag',
    'Scale',
    'Heart',
];

const isPascalCase = (key: string): boolean => {
    return /^[A-Z][a-zA-Z0-9]+$/.test(key);
};

const filteredIcons = computed(() => {
    if (!search.value.trim()) {
        return curatedIcons;
    }

    const query = search.value.toLowerCase();
    return Object.keys(icons)
        .filter((key) => isPascalCase(key) && key.toLowerCase().includes(query))
        .slice(0, 60);
});

function selectIcon(iconName: string) {
    emit('update:modelValue', iconName);
    open.value = false;
    search.value = '';
}
</script>

<template>
    <div>
        <Label>
            Icon
            <span class="ml-0.5 text-red-500">*</span>
        </Label>
        <Popover v-model:open="open">
            <PopoverTrigger as-child>
                <Button
                    variant="outline"
                    role="combobox"
                    :aria-expanded="open"
                    class="mt-1 w-full justify-between"
                >
                    <span class="flex items-center gap-2">
                        <DynamicIcon
                            v-if="modelValue"
                            :name="modelValue"
                            :size="16"
                        />
                        <span>{{
                            modelValue ? modelValue : 'Select icon...'
                        }}</span>
                    </span>
                    <ChevronsUpDown
                        class="ml-2 size-4 shrink-0 opacity-50"
                    />
                </Button>
            </PopoverTrigger>
            <PopoverContent class="w-80 p-3" align="start">
                <Input
                    v-model="search"
                    placeholder="Search icons..."
                    class="mb-3"
                />
                <div
                    v-if="filteredIcons.length > 0"
                    class="grid grid-cols-6 gap-1 max-h-96 overflow-y-auto"
                >
                    <button
                        v-for="iconName in filteredIcons"
                        :key="iconName"
                        type="button"
                        class="flex size-9 cursor-pointer items-center justify-center rounded-md transition-colors hover:bg-accent"
                        :class="
                            modelValue === iconName
                                ? 'bg-primary text-primary-foreground'
                                : ''
                        "
                        :aria-label="iconName"
                        @click="selectIcon(iconName)"
                    >
                        <DynamicIcon :name="iconName" :size="20" />
                    </button>
                </div>
                <p
                    v-else
                    class="py-6 text-center text-sm text-muted-foreground"
                >
                    No icons found
                </p>
            </PopoverContent>
        </Popover>
        <InputError :message="error" class="mt-1" />
    </div>
</template>
