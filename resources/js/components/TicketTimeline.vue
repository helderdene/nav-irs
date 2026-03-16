<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue';
import type { TimelineEntry } from '@/types/ticket';

defineProps<{
    entries: TimelineEntry[];
}>();

function formatDateTime(dateString: string): string {
    const date = new Date(dateString);
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const month = months[date.getMonth()];
    const day = date.getDate();
    const year = date.getFullYear();
    const hours = date.getHours();
    const minutes = String(date.getMinutes()).padStart(2, '0');
    const ampm = hours >= 12 ? 'PM' : 'AM';
    const hour12 = hours % 12 || 12;
    return `${month} ${day}, ${year} at ${hour12}:${minutes} ${ampm}`;
}
</script>

<template>
    <div class="rounded-xl border bg-white p-6">
        <h2 class="border-b pb-3 mb-4 text-sm font-semibold">Status History</h2>

        <div v-if="entries.length === 0" class="text-sm text-muted-foreground">
            No status changes recorded.
        </div>

        <div v-else class="relative">
            <div class="absolute left-3 top-0 bottom-0 w-0.5 bg-border" />

            <div
                v-for="entry in entries"
                :key="entry.id"
                class="relative flex gap-4 pb-6 last:pb-0"
            >
                <div
                    class="relative z-10 mt-1.5 flex size-6 shrink-0 items-center justify-center rounded-full border-2 border-background bg-muted"
                >
                    <div class="size-2 rounded-full bg-foreground" />
                </div>

                <div class="min-w-0 flex-1">
                    <StatusBadge :status="entry.to_status" />
                    <p v-if="entry.note" class="mt-1 text-sm text-foreground">
                        {{ entry.note }}
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{ entry.changed_by_name }} &mdash; {{ formatDateTime(entry.created_at) }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
