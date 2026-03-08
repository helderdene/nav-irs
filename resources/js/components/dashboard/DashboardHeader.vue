<script setup lang="ts">
defineProps<{
    greeting: string;
    userName: string;
    currentDate: string;
}>();
</script>

<template>
    <div>
        <h1 class="text-2xl font-bold text-foreground">
            {{ greeting }}, {{ userName }}
        </h1>
        <p class="mt-1 text-sm text-muted-foreground">
            Here's what's happening across all monitoring units today &mdash;
            {{ currentDate }}
        </p>
    </div>
</template>
