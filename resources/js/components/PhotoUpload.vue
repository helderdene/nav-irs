<script setup lang="ts">
import { ImagePlus, Upload, X } from 'lucide-vue-next';
import { computed, onUnmounted, reactive, ref, watch } from 'vue';

export interface PhotoSlot {
    key: string;
    label: string;
}

type Props = {
    slots: PhotoSlot[];
    modelValue: Record<string, File | null>;
    existingPhotos?: Record<string, string | null>;
    isSubmitted?: boolean;
    errors?: Record<string, string>;
};

const props = withDefaults(defineProps<Props>(), {
    existingPhotos: () => ({}),
    isSubmitted: false,
    errors: () => ({}),
});

const emit = defineEmits<{
    'update:modelValue': [value: Record<string, File | null>];
}>();

const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const MAX_FILE_SIZE = 10 * 1024 * 1024;

const previews = reactive<Record<string, string | null>>({});
const slotErrors = reactive<Record<string, string | null>>({});
const dragActive = ref(false);
const dragCounter = ref(0);
const fileInputRef = ref<HTMLInputElement | null>(null);
const slotFileInputRefs = ref<Record<string, HTMLInputElement | null>>({});

function validateFile(file: File): string | null {
    if (!ACCEPTED_TYPES.includes(file.type)) {
        return 'Only JPG, PNG, and WEBP files are allowed';
    }
    if (file.size > MAX_FILE_SIZE) {
        return 'File must be smaller than 10MB';
    }
    return null;
}

const emptySlots = computed(() =>
    props.slots.filter(
        (slot) =>
            !props.modelValue[slot.key] && !props.existingPhotos?.[slot.key],
    ),
);

const showDropZone = computed(
    () => emptySlots.value.length > 0 && !props.isSubmitted,
);

function hasPhoto(slotKey: string): boolean {
    return !!(props.modelValue[slotKey] || props.existingPhotos?.[slotKey]);
}

function getPhotoSrc(slotKey: string): string | null {
    if (previews[slotKey]) {
        return previews[slotKey];
    }
    if (props.existingPhotos?.[slotKey]) {
        return props.existingPhotos[slotKey];
    }
    return null;
}

function assignFileToSlot(slotKey: string, file: File): void {
    const error = validateFile(file);
    if (error) {
        slotErrors[slotKey] = error;
        return;
    }

    slotErrors[slotKey] = null;

    if (previews[slotKey]) {
        URL.revokeObjectURL(previews[slotKey]!);
    }

    previews[slotKey] = URL.createObjectURL(file);

    emit('update:modelValue', {
        ...props.modelValue,
        [slotKey]: file,
    });
}

function handleDragEnter(): void {
    dragCounter.value++;
    dragActive.value = true;
}

function handleDragLeave(): void {
    dragCounter.value--;
    if (dragCounter.value === 0) {
        dragActive.value = false;
    }
}

function handleDrop(event: DragEvent): void {
    dragCounter.value = 0;
    dragActive.value = false;

    const files = event.dataTransfer?.files;
    if (!files || files.length === 0) {
        return;
    }

    const availableSlots = emptySlots.value;
    const filesToAssign = Math.min(files.length, availableSlots.length);

    for (let i = 0; i < filesToAssign; i++) {
        assignFileToSlot(availableSlots[i].key, files[i]);
    }
}

function handleZoneClick(): void {
    fileInputRef.value?.click();
}

function handleZoneFileSelect(event: Event): void {
    const input = event.target as HTMLInputElement;
    const files = input.files;
    if (!files || files.length === 0) {
        return;
    }

    const availableSlots = emptySlots.value;
    const filesToAssign = Math.min(files.length, availableSlots.length);

    for (let i = 0; i < filesToAssign; i++) {
        assignFileToSlot(availableSlots[i].key, files[i]);
    }

    input.value = '';
}

function handleSlotClick(slotKey: string): void {
    if (props.isSubmitted) {
        return;
    }
    slotFileInputRefs.value[slotKey]?.click();
}

function handleSlotFileSelect(event: Event, slotKey: string): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) {
        return;
    }

    assignFileToSlot(slotKey, file);
    input.value = '';
}

function removePhoto(slotKey: string): void {
    if (previews[slotKey]) {
        URL.revokeObjectURL(previews[slotKey]!);
        previews[slotKey] = null;
    }

    slotErrors[slotKey] = null;

    emit('update:modelValue', {
        ...props.modelValue,
        [slotKey]: null,
    });
}

function getSlotError(slotKey: string): string | null {
    return slotErrors[slotKey] || props.errors?.[slotKey] || null;
}

watch(
    () => props.modelValue,
    (newVal) => {
        for (const slot of props.slots) {
            if (!newVal[slot.key] && previews[slot.key]) {
                URL.revokeObjectURL(previews[slot.key]!);
                previews[slot.key] = null;
            }
        }
    },
);

onUnmounted(() => {
    for (const url of Object.values(previews)) {
        if (url) {
            URL.revokeObjectURL(url);
        }
    }
});
</script>

<template>
    <div class="space-y-3">
        <!-- Drag-and-drop upload zone -->
        <div
            v-if="showDropZone"
            class="cursor-pointer rounded-xl border-2 border-dashed p-7 text-center transition-all"
            :class="[
                dragActive
                    ? 'border-blue-500 bg-sky-50'
                    : 'border-border bg-muted/30 hover:border-blue-500 hover:bg-sky-50',
            ]"
            @dragover.prevent
            @dragenter.prevent="handleDragEnter"
            @dragleave="handleDragLeave"
            @drop.prevent="handleDrop"
            @click="handleZoneClick"
        >
            <Upload class="mx-auto mb-2 size-8 text-muted-foreground" />
            <p class="text-sm font-medium text-foreground">
                Drag & drop photos here
            </p>
            <p class="mt-1 text-xs text-muted-foreground">or click to browse</p>
            <input
                ref="fileInputRef"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                multiple
                class="hidden"
                @click.stop
                @change="handleZoneFileSelect"
            />
        </div>

        <!-- Thumbnail grid -->
        <div class="grid grid-cols-3 gap-2.5">
            <div
                v-for="slot in slots"
                :key="slot.key"
                class="relative flex min-h-[90px] cursor-pointer flex-col items-center justify-center gap-1 overflow-hidden rounded-[10px] border p-2.5 text-center transition-all"
                :class="[
                    hasPhoto(slot.key)
                        ? 'border-blue-200 bg-blue-50'
                        : 'bg-muted/30 hover:border-blue-500 hover:shadow-md',
                ]"
                @click="!hasPhoto(slot.key) && handleSlotClick(slot.key)"
            >
                <!-- Thumbnail preview -->
                <template v-if="hasPhoto(slot.key)">
                    <img
                        :src="getPhotoSrc(slot.key) ?? undefined"
                        :alt="slot.label"
                        class="h-full w-full rounded object-cover"
                    />
                    <!-- Remove button -->
                    <button
                        v-if="!isSubmitted"
                        type="button"
                        class="absolute top-1 right-1 flex size-5 items-center justify-center rounded-full bg-red-500 text-white transition-opacity hover:bg-red-600"
                        @click.stop="removePhoto(slot.key)"
                    >
                        <X class="size-3" />
                    </button>
                </template>

                <!-- Empty slot placeholder -->
                <template v-else>
                    <ImagePlus class="size-6 text-muted-foreground" />
                    <span
                        class="text-[10px] font-semibold tracking-[0.06em] text-muted-foreground uppercase"
                    >
                        {{ slot.label }}
                    </span>
                </template>

                <!-- Hidden file input per slot -->
                <input
                    :ref="
                        (el) =>
                            (slotFileInputRefs[slot.key] =
                                el as HTMLInputElement | null)
                    "
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="hidden"
                    @click.stop
                    @change="handleSlotFileSelect($event, slot.key)"
                />
            </div>
        </div>

        <!-- Per-slot error messages -->
        <div v-for="slot in slots" :key="`error-${slot.key}`">
            <p v-if="getSlotError(slot.key)" class="text-sm text-red-600">
                {{ slot.label }}: {{ getSlotError(slot.key) }}
            </p>
        </div>
    </div>
</template>
