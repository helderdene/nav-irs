<script setup lang="ts">
import { Search, X } from 'lucide-vue-next';

import { Input } from '@/components/ui/input';
import type { FilterConfig } from '@/types';

const props = defineProps<{
    filters: FilterConfig[];
    modelValue: Record<string, string | null>;
    hasActiveFilters: boolean;
}>();

const emit = defineEmits<{
    'update:modelValue': [Record<string, string | null>];
    clear: [];
}>();

function updateFilter(key: string, value: string | null): void {
    const updated = { ...props.modelValue, [key]: value || null };
    emit('update:modelValue', updated);
}
</script>

<template>
    <div
        class="flex flex-wrap items-end gap-[10px] rounded-[10px] border bg-white px-4 py-3"
    >
        <template v-for="(filter, index) in filters" :key="filter.key">
            <!-- Vertical divider between filters -->
            <div v-if="index > 0" class="mx-1 h-5 w-px bg-border" />

            <!-- Search filter -->
            <div v-if="filter.type === 'search'" class="flex flex-col gap-1">
                <label
                    class="text-xs font-medium whitespace-nowrap text-muted-foreground"
                    >{{ filter.label }}</label
                >
                <div class="relative">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        :model-value="modelValue[filter.key] ?? ''"
                        :placeholder="filter.placeholder ?? 'Search...'"
                        class="h-8 w-[220px] pl-8 text-[13px]"
                        @update:model-value="
                            updateFilter(filter.key, ($event as string) || null)
                        "
                    />
                </div>
            </div>

            <!-- Select filter -->
            <div
                v-else-if="filter.type === 'select'"
                class="flex flex-col gap-1"
            >
                <label
                    class="text-xs font-medium whitespace-nowrap text-muted-foreground"
                    >{{ filter.label }}</label
                >
                <select
                    :value="modelValue[filter.key] ?? ''"
                    class="h-8 rounded-[7px] border border-input bg-muted/30 px-3 py-1.5 text-[13px] outline-none focus:border-cctv-blue2 focus:bg-white"
                    @change="
                        updateFilter(
                            filter.key,
                            ($event.target as HTMLSelectElement).value || null,
                        )
                    "
                >
                    <option value="">
                        {{ filter.placeholder ?? `All ${filter.label}` }}
                    </option>
                    <option
                        v-for="opt in filter.options"
                        :key="opt.value"
                        :value="opt.value"
                    >
                        {{ opt.label }}
                    </option>
                </select>
            </div>

            <!-- Date filter -->
            <div v-else-if="filter.type === 'date'" class="flex flex-col gap-1">
                <label
                    class="text-xs font-medium whitespace-nowrap text-muted-foreground"
                    >{{ filter.label }}</label
                >
                <input
                    type="date"
                    :value="modelValue[filter.key] ?? ''"
                    class="h-8 rounded-[7px] border border-input bg-muted/30 px-3 py-1.5 text-[13px] outline-none focus:border-cctv-blue2 focus:bg-white"
                    @change="
                        updateFilter(
                            filter.key,
                            ($event.target as HTMLInputElement).value || null,
                        )
                    "
                />
            </div>
        </template>

        <!-- Clear all button -->
        <button
            v-if="hasActiveFilters"
            class="flex h-8 cursor-pointer items-center gap-1 text-xs text-muted-foreground transition-colors hover:text-foreground"
            @click="emit('clear')"
        >
            <X class="size-3.5" />
            Clear all
        </button>
    </div>
</template>
