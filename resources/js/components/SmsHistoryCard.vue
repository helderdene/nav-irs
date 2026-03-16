<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue';
import type { SmsLogEntry } from '@/types/ticket';

defineProps<{
    logs: SmsLogEntry[];
}>();

function formatDateTime(d: string): string {
    const date = new Date(d);
    const mm = String(date.getMonth() + 1).padStart(2, '0');
    const dd = String(date.getDate()).padStart(2, '0');
    const yyyy = date.getFullYear();
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${mm}/${dd}/${yyyy} ${hours}:${minutes}`;
}
</script>

<template>
    <div class="rounded-xl border bg-white p-6">
        <h2 class="mb-4 border-b pb-3 text-sm font-semibold">SMS History</h2>

        <p
            v-if="logs.length === 0"
            class="text-sm text-muted-foreground"
        >
            No SMS messages sent yet.
        </p>

        <div v-else class="divide-y">
            <div
                v-for="log in logs"
                :key="log.id"
                class="flex items-start gap-3 py-2 first:pt-0 last:pb-0"
            >
                <StatusBadge :status="log.status" />

                <div class="min-w-0 flex-1 space-y-1">
                    <span class="truncate text-sm">
                        {{ log.message.slice(0, 50) }}{{ log.message.length > 50 ? '...' : '' }}
                    </span>

                    <p
                        v-if="log.status === 'failed' && log.error_message"
                        class="text-xs text-destructive"
                    >
                        {{ log.error_message }}
                    </p>

                    <p class="text-xs text-muted-foreground">
                        {{ formatDateTime(log.created_at) }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
