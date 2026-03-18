<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import PhotoUpload from '@/components/PhotoUpload.vue';
import type { DynamicIncidentFormData, PhotoSlotDef } from './types';

type Props = {
    form: InertiaForm<DynamicIncidentFormData>;
    photoSlots: PhotoSlotDef[];
};

const props = defineProps<Props>();

const uploadSlots = computed(() =>
    props.photoSlots.map((s) => ({ key: s.key, label: s.label })),
);

const photosModel = computed(() => {
    const result: Record<string, File | null> = {};
    for (const slot of props.photoSlots) {
        result[slot.key] = props.form.photos[slot.key] ?? null;
    }
    return result;
});

function handleUpdate(value: Record<string, File | null>): void {
    for (const slot of props.photoSlots) {
        props.form.photos[slot.key] = value[slot.key] ?? null;
    }
}
</script>

<template>
    <div>
        <h3 class="mb-1 text-lg font-semibold text-foreground">Photos</h3>
        <p class="mb-4 text-sm text-muted-foreground">
            Upload photos related to this incident. JPG, PNG, or WEBP (max 10MB
            each).
        </p>
        <PhotoUpload
            :slots="uploadSlots"
            :model-value="photosModel"
            @update:model-value="handleUpdate"
        />
    </div>
</template>
