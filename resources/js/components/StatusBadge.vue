<script setup lang="ts">
import { cva } from 'class-variance-authority';
import { computed } from 'vue';
import { cn } from '@/lib/utils';

type Props = {
    status: string;
    label?: string;
};

const props = defineProps<Props>();

const statusBadgeVariants = cva(
    'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 font-mono text-[11px] font-semibold whitespace-nowrap uppercase',
    {
        variants: {
            status: {
                positive: 'bg-green-100 text-green-700',
                negative: 'bg-red-100 text-red-700',
                pending: 'bg-yellow-100 text-yellow-700',
                open: 'bg-sky-100 text-blue-600',
                closed: 'bg-slate-100 text-slate-500',
                approved: 'bg-green-100 text-green-800',
                for_approval: 'bg-yellow-100 text-yellow-700',
                ovr: 'bg-orange-100 text-orange-700',
                resolved: 'bg-green-100 text-green-700',
                unresolved: 'bg-red-100 text-red-700',
                individual: 'bg-blue-100 text-blue-700',
                pedestrian: 'bg-orange-100 text-orange-700',
                passenger: 'bg-purple-100 text-purple-700',
                cleaned: 'bg-green-100 text-green-700',
                active: 'bg-green-100 text-green-700',
                assigned: 'bg-purple-100 text-purple-700',
                in_progress: 'bg-amber-100 text-amber-700',
                inactive: 'bg-slate-100 text-slate-500',
                sent: 'bg-green-100 text-green-700',
                failed: 'bg-red-100 text-red-700',
                queued: 'bg-yellow-100 text-yellow-700',
            },
        },
    },
);

const dotColors: Record<string, string> = {
    positive: 'bg-green-600',
    negative: 'bg-red-600',
    pending: 'bg-yellow-600',
    open: 'bg-blue-500',
    closed: 'bg-slate-500',
    approved: 'bg-green-600',
    for_approval: 'bg-yellow-600',
    ovr: 'bg-orange-600',
    resolved: 'bg-green-600',
    unresolved: 'bg-red-600',
    individual: 'bg-blue-600',
    pedestrian: 'bg-orange-600',
    passenger: 'bg-purple-600',
    cleaned: 'bg-green-600',
    active: 'bg-green-600',
    assigned: 'bg-purple-600',
    in_progress: 'bg-amber-600',
    inactive: 'bg-slate-500',
    sent: 'bg-green-600',
    failed: 'bg-red-600',
    queued: 'bg-yellow-600',
};

const validStatuses = new Set(Object.keys(dotColors));

const normalizedStatus = computed(() =>
    validStatuses.has(props.status) ? props.status : 'closed',
);

const displayLabel = computed(() => {
    if (props.label) {
        return props.label;
    }

    return props.status.replace(/_/g, ' ');
});
</script>

<template>
    <span :class="statusBadgeVariants({ status: normalizedStatus as any })">
        <span
            :class="
                cn(
                    'h-1.5 w-1.5 shrink-0 rounded-full',
                    dotColors[normalizedStatus] || 'bg-slate-500',
                )
            "
        />
        <span>{{ displayLabel }}</span>
    </span>
</template>
