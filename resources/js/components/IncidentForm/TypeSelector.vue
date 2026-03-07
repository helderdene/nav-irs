<script setup lang="ts">
import { Card, CardContent } from '@/components/ui/card';
import {
    AlertTriangle,
    Car,
    FileSearch,
    FileWarning,
    ShieldAlert,
    Trash2,
    Zap,
} from 'lucide-vue-next';
import { computed, type Component } from 'vue';

type Props = {
    allowedTypes: string[];
    selectedType?: string | null;
};

const props = withDefaults(defineProps<Props>(), {
    selectedType: null,
});

const emit = defineEmits<{
    (e: 'select', type: string): void;
}>();

type TypeCard = {
    slug: string;
    icon: Component;
    name: string;
    description: string;
};

const allTypes: TypeCard[] = [
    { slug: 'request', icon: FileSearch, name: 'CCTV Footage Request', description: 'Request and track CCTV footage for cases' },
    { slug: 'vio-ovr', icon: FileWarning, name: 'Violation w/ OVR', description: 'Traffic violation with OVR citation' },
    { slug: 'vio-no-ovr', icon: AlertTriangle, name: 'Violation w/o OVR', description: 'Traffic violation without OVR citation' },
    { slug: 'accident', icon: Car, name: 'Vehicular Accident', description: 'Vehicle collision or emergency incident' },
    { slug: 'apprehension', icon: ShieldAlert, name: 'Apprehension', description: 'Formal traffic apprehension with CTPMO' },
    { slug: 'waste', icon: Trash2, name: 'Waste Disposal', description: 'Illegal waste dumping incident' },
    { slug: 'electrical', icon: Zap, name: 'Electrical Incident', description: 'Electrical hazard or incident' },
];

const filteredTypes = computed(() =>
    allTypes.filter((t) => props.allowedTypes.includes(t.slug)),
);
</script>

<template>
    <div>
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-foreground">Select Incident Type</h2>
            <p class="text-sm text-muted-foreground">Choose the type of incident to log.</p>
        </div>

        <!-- Desktop: 3-column grid -->
        <div class="hidden gap-3 sm:grid sm:grid-cols-3">
            <Card
                v-for="typeCard in filteredTypes"
                :key="typeCard.slug"
                class="cursor-pointer transition-all hover:shadow-md"
                :class="[
                    selectedType === typeCard.slug
                        ? 'border-blue-500 ring-2 ring-blue-200'
                        : 'hover:border-blue-300',
                ]"
                @click="emit('select', typeCard.slug)"
            >
                <CardContent class="flex flex-col items-center gap-2 p-4 text-center">
                    <component :is="typeCard.icon" class="size-7 text-blue-600" />
                    <span class="text-sm font-semibold text-foreground">{{ typeCard.name }}</span>
                    <span class="text-xs text-muted-foreground">{{ typeCard.description }}</span>
                </CardContent>
            </Card>
        </div>

        <!-- Mobile: stacked list -->
        <div class="flex flex-col gap-2 sm:hidden">
            <Card
                v-for="typeCard in filteredTypes"
                :key="typeCard.slug"
                class="cursor-pointer transition-all hover:shadow-md"
                :class="[
                    selectedType === typeCard.slug
                        ? 'border-blue-500 ring-2 ring-blue-200'
                        : 'hover:border-blue-300',
                ]"
                @click="emit('select', typeCard.slug)"
            >
                <CardContent class="flex items-center gap-3 p-3">
                    <component :is="typeCard.icon" class="size-6 shrink-0 text-blue-600" />
                    <div class="min-w-0">
                        <span class="text-sm font-semibold text-foreground">{{ typeCard.name }}</span>
                        <p class="text-xs text-muted-foreground">{{ typeCard.description }}</p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
