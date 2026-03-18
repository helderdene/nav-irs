<script setup lang="ts">
import { ChevronDown } from 'lucide-vue-next';
import { ref } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import type { CategoryData, IncidentTypeData } from './types';

type Props = {
    categories: CategoryData[];
    selectedTypeId: number | null;
};

defineProps<Props>();

const emit = defineEmits<{
    (e: 'select', type: IncidentTypeData): void;
}>();

const colorClasses: Record<string, { bg50: string; border500: string }> = {
    red: { bg50: 'bg-red-50', border500: 'border-red-500' },
    orange: { bg50: 'bg-orange-50', border500: 'border-orange-500' },
    amber: { bg50: 'bg-amber-50', border500: 'border-amber-500' },
    yellow: { bg50: 'bg-yellow-50', border500: 'border-yellow-500' },
    green: { bg50: 'bg-green-50', border500: 'border-green-500' },
    emerald: { bg50: 'bg-emerald-50', border500: 'border-emerald-500' },
    sky: { bg50: 'bg-sky-50', border500: 'border-sky-500' },
    blue: { bg50: 'bg-blue-50', border500: 'border-blue-500' },
    purple: { bg50: 'bg-purple-50', border500: 'border-purple-500' },
    rose: { bg50: 'bg-rose-50', border500: 'border-rose-500' },
    slate: { bg50: 'bg-slate-50', border500: 'border-slate-500' },
    gray: { bg50: 'bg-gray-50', border500: 'border-gray-500' },
};

const iconColorClasses: Record<string, string> = {
    red: 'text-red-600',
    orange: 'text-orange-600',
    amber: 'text-amber-600',
    yellow: 'text-yellow-600',
    green: 'text-green-600',
    emerald: 'text-emerald-600',
    sky: 'text-sky-600',
    blue: 'text-blue-600',
    purple: 'text-purple-600',
    rose: 'text-rose-600',
    slate: 'text-slate-600',
    gray: 'text-gray-600',
};

const openStates = ref<Record<number, boolean>>({});

function isOpen(catId: number, index: number): boolean {
    return openStates.value[catId] ?? index === 0;
}

function toggleOpen(catId: number, index: number): void {
    const current = openStates.value[catId] ?? index === 0;
    openStates.value[catId] = !current;
}
</script>

<template>
    <div>
        <div class="mb-4">
            <h3 class="text-lg font-semibold text-foreground">
                Select Incident Type
            </h3>
            <p class="text-sm text-muted-foreground">
                Choose the type of incident to log.
            </p>
        </div>

        <!-- Desktop layout: category-grouped 3-column grid -->
        <div class="hidden space-y-6 sm:block">
            <div v-for="cat in categories" :key="cat.id">
                <div
                    class="flex items-center gap-2 rounded-lg border-l-4 px-4 py-2"
                    :class="[
                        colorClasses[cat.color]?.border500 ??
                            'border-gray-500',
                        colorClasses[cat.color]?.bg50 ?? 'bg-gray-50',
                    ]"
                >
                    <DynamicIcon
                        :name="cat.icon"
                        class="size-4"
                        :class="
                            iconColorClasses[cat.color] ?? 'text-gray-600'
                        "
                    />
                    <span class="text-sm font-semibold text-foreground">{{
                        cat.name
                    }}</span>
                </div>
                <div class="mt-4 grid grid-cols-3 gap-4">
                    <button
                        v-for="type in cat.incident_types"
                        :key="type.id"
                        type="button"
                        class="flex flex-col items-center gap-2 rounded-lg border p-4 text-center transition-all hover:border-blue-300 hover:shadow-md"
                        :class="
                            selectedTypeId === type.id
                                ? 'border-blue-500 ring-2 ring-blue-200'
                                : 'border-gray-200'
                        "
                        @click="emit('select', type)"
                    >
                        <DynamicIcon
                            :name="type.icon"
                            class="size-6"
                            :class="
                                iconColorClasses[cat.color] ?? 'text-gray-600'
                            "
                        />
                        <span class="text-sm font-medium">{{
                            type.name
                        }}</span>
                        <span
                            v-if="type.description"
                            class="text-xs text-muted-foreground"
                            >{{ type.description }}</span
                        >
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile layout: collapsible accordion sections -->
        <div class="space-y-2 sm:hidden">
            <Collapsible
                v-for="(cat, index) in categories"
                :key="cat.id"
                :default-open="index === 0"
                @update:open="(val: boolean) => (openStates[cat.id] = val)"
            >
                <CollapsibleTrigger
                    class="flex min-h-[44px] w-full items-center justify-between rounded-lg border-l-4 px-4 py-2"
                    :class="
                        colorClasses[cat.color]?.border500 ??
                        'border-gray-500'
                    "
                    @click="toggleOpen(cat.id, index)"
                >
                    <div class="flex items-center gap-2">
                        <DynamicIcon
                            :name="cat.icon"
                            class="size-4"
                            :class="
                                iconColorClasses[cat.color] ?? 'text-gray-600'
                            "
                        />
                        <span class="text-sm font-semibold">{{
                            cat.name
                        }}</span>
                    </div>
                    <ChevronDown
                        class="size-4 transition-transform duration-200"
                        :class="{ 'rotate-180': isOpen(cat.id, index) }"
                    />
                </CollapsibleTrigger>
                <CollapsibleContent class="space-y-2 pt-2">
                    <button
                        v-for="type in cat.incident_types"
                        :key="type.id"
                        type="button"
                        class="flex w-full items-center gap-3 rounded-lg border p-4 transition-all"
                        :class="
                            selectedTypeId === type.id
                                ? 'border-blue-500 ring-2 ring-blue-200'
                                : 'border-gray-200 hover:border-blue-300'
                        "
                        @click="emit('select', type)"
                    >
                        <DynamicIcon
                            :name="type.icon"
                            class="size-5"
                            :class="
                                iconColorClasses[cat.color] ?? 'text-gray-600'
                            "
                        />
                        <div class="text-left">
                            <p class="text-sm font-medium">{{ type.name }}</p>
                            <p
                                v-if="type.description"
                                class="text-xs text-muted-foreground"
                            >
                                {{ type.description }}
                            </p>
                        </div>
                    </button>
                </CollapsibleContent>
            </Collapsible>
        </div>
    </div>
</template>
