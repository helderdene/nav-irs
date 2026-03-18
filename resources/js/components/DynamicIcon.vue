<script setup lang="ts">
import * as icons from 'lucide-vue-next';
import { computed } from 'vue';

type Props = {
    name: string;
    size?: number;
    class?: string;
};

const props = withDefaults(defineProps<Props>(), {
    size: 16,
});

const iconComponent = computed(() => {
    return (icons as Record<string, any>)[props.name] ?? icons.HelpCircle;
});
</script>

<template>
    <component :is="iconComponent" :size="size" :class="props.class" />
</template>
