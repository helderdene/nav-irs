<script setup lang="ts">
import PhotoUpload from '@/components/PhotoUpload.vue';
import type { InertiaForm } from '@inertiajs/vue3';
import type { IncidentFormData, PhotoSlotDef } from './types';
import { computed } from 'vue';

type Props = {
    form: InertiaForm<IncidentFormData>;
    selectedType: string | null;
    photoSlots: PhotoSlotDef[];
};

const props = defineProps<Props>();

const uploadSlots = computed(() =>
    props.photoSlots.map((s) => ({ key: s.key, label: s.label })),
);

const photosModel = computed(() => {
    const result: Record<string, File | null> = {};
    for (const slot of props.photoSlots) {
        result[slot.key] = props.form[slot.key as keyof IncidentFormData] as File | null ?? null;
    }
    return result;
});

function handleUpdate(value: Record<string, File | null>): void {
    for (const slot of props.photoSlots) {
        const key = slot.key as keyof IncidentFormData;
        (props.form as unknown as Record<string, File | null>)[key] = value[slot.key] ?? null;
    }
}
</script>

<template>
    <div>
        <h3 class="mb-1 text-lg font-semibold text-foreground">Photos</h3>
        <p class="mb-4 text-sm text-muted-foreground">
            Upload photos related to this incident. JPG, PNG, or WEBP (max 10MB each).
            <template v-if="selectedType === 'waste'">
                <br /><span class="font-medium text-amber-600">Before and after photos are required for waste disposal incidents.</span>
            </template>
        </p>
        <PhotoUpload
            :slots="uploadSlots"
            :model-value="photosModel"
            @update:model-value="handleUpdate"
        />
    </div>
</template>
