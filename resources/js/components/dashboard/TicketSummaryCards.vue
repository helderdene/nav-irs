<script setup lang="ts">
import { CircleDot, Clock, Loader, UserCheck } from 'lucide-vue-next';

import type { TicketSummary } from '@/types/ticket';

defineProps<{
    summary: TicketSummary;
}>();
</script>

<template>
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <!-- Open Tickets -->
        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-muted-foreground">Open Tickets</p>
                    <p class="text-3xl font-semibold text-foreground">
                        {{ summary.open }}
                    </p>
                </div>
                <div
                    class="flex size-10 items-center justify-center rounded-full bg-sky-100"
                >
                    <CircleDot class="size-5 text-sky-600" />
                </div>
            </div>
        </div>

        <!-- Assigned -->
        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-muted-foreground">Assigned</p>
                    <p class="text-3xl font-semibold text-foreground">
                        {{ summary.assigned }}
                    </p>
                </div>
                <div
                    class="flex size-10 items-center justify-center rounded-full bg-purple-100"
                >
                    <UserCheck class="size-5 text-purple-600" />
                </div>
            </div>
        </div>

        <!-- In Progress -->
        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-muted-foreground">In Progress</p>
                    <p class="text-3xl font-semibold text-foreground">
                        {{ summary.in_progress }}
                    </p>
                </div>
                <div
                    class="flex size-10 items-center justify-center rounded-full bg-amber-100"
                >
                    <Loader class="size-5 text-amber-600" />
                </div>
            </div>
        </div>

        <!-- Avg Resolution -->
        <div class="rounded-xl border bg-white p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-muted-foreground">Avg Resolution</p>
                    <p class="text-3xl font-semibold text-foreground">
                        {{ summary.avg_resolution_hours }}h
                    </p>
                </div>
                <div
                    class="flex size-10 items-center justify-center rounded-full bg-green-100"
                >
                    <Clock class="size-5 text-green-600" />
                </div>
            </div>
        </div>
    </div>
</template>
