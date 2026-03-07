<script setup lang="ts">
import { Check } from 'lucide-vue-next';
import { computed } from 'vue';

type Props = {
    currentStep: number;
    step3Label?: string;
};

const props = withDefaults(defineProps<Props>(), {
    step3Label: 'Details',
});

const emit = defineEmits<{
    (e: 'go-to-step', step: number): void;
}>();

const steps = computed(() => [
    { number: 1, label: 'Type' },
    { number: 2, label: 'Info' },
    { number: 3, label: props.step3Label },
    { number: 4, label: 'Photos' },
    { number: 5, label: 'Review' },
]);

function isCompleted(step: number): boolean {
    return step < props.currentStep;
}

function isCurrent(step: number): boolean {
    return step === props.currentStep;
}

function handleClick(step: number): void {
    if (isCompleted(step)) {
        emit('go-to-step', step);
    }
}
</script>

<template>
    <nav class="mb-6" aria-label="Form progress">
        <ol class="flex items-center justify-between">
            <li
                v-for="(step, index) in steps"
                :key="step.number"
                class="flex flex-1 items-center"
                :class="{ 'flex-none': index === steps.length - 1 }"
            >
                <div class="flex flex-col items-center gap-1.5">
                    <!-- Step circle -->
                    <button
                        type="button"
                        class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold transition-colors"
                        :class="[
                            isCompleted(step.number) && 'cursor-pointer bg-blue-600 text-white hover:bg-blue-700',
                            isCurrent(step.number) && 'cursor-default bg-blue-600 text-white',
                            !isCompleted(step.number) && !isCurrent(step.number) && 'cursor-default border-2 border-gray-300 text-gray-400',
                        ]"
                        :disabled="!isCompleted(step.number)"
                        @click="handleClick(step.number)"
                    >
                        <Check v-if="isCompleted(step.number)" class="size-4" />
                        <span v-else>{{ step.number }}</span>
                    </button>
                    <!-- Step label -->
                    <span
                        class="text-xs font-medium"
                        :class="[
                            isCurrent(step.number) || isCompleted(step.number) ? 'text-blue-600' : 'text-gray-400',
                        ]"
                    >
                        {{ step.label }}
                    </span>
                </div>
                <!-- Connector line -->
                <div
                    v-if="index < steps.length - 1"
                    class="mx-2 mb-5 h-0.5 flex-1"
                    :class="[
                        isCompleted(step.number + 1) || isCurrent(step.number + 1) ? 'bg-blue-600' : 'bg-gray-200',
                    ]"
                />
            </li>
        </ol>
    </nav>
</template>
