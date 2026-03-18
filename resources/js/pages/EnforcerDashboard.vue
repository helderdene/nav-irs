<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Clock, MapPin, Users } from 'lucide-vue-next';

import DynamicIcon from '@/components/DynamicIcon.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

interface EnforcerTypeCount {
    id: number;
    name: string;
    icon: string;
    color: string;
    today_count: number;
    year_count: number;
}

interface EnforcerActivityEntry {
    id: number;
    doc_number: string;
    type_name: string;
    type_icon: string;
    type_color: string;
    time: string;
    location: string;
    date: string;
    custom_fields_summary: string;
}

const props = defineProps<{
    greeting: string;
    userName: string;
    currentDate: string;
    typeCounts: EnforcerTypeCount[];
    totalThisYear: number;
    team: string | null;
    recentActivity: EnforcerActivityEntry[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
    },
];

const summaryCardColorClasses: Record<string, { bg: string; icon: string }> = {
    red: { bg: 'bg-red-100', icon: 'text-red-600' },
    orange: { bg: 'bg-orange-100', icon: 'text-orange-600' },
    amber: { bg: 'bg-amber-100', icon: 'text-amber-600' },
    yellow: { bg: 'bg-yellow-100', icon: 'text-yellow-600' },
    green: { bg: 'bg-green-100', icon: 'text-green-600' },
    emerald: { bg: 'bg-emerald-100', icon: 'text-emerald-600' },
    sky: { bg: 'bg-sky-100', icon: 'text-sky-600' },
    blue: { bg: 'bg-blue-100', icon: 'text-blue-600' },
    purple: { bg: 'bg-purple-100', icon: 'text-purple-600' },
    rose: { bg: 'bg-rose-100', icon: 'text-rose-600' },
    slate: { bg: 'bg-slate-100', icon: 'text-slate-600' },
    gray: { bg: 'bg-gray-100', icon: 'text-gray-600' },
};

function getColorClasses(color: string): { bg: string; icon: string } {
    return summaryCardColorClasses[color] ?? summaryCardColorClasses.slate;
}

function formatTime(time: string): string {
    if (!time) return '';
    const [hours, minutes] = time.split(':');
    const h = parseInt(hours, 10);
    const ampm = h >= 12 ? 'PM' : 'AM';
    const displayHour = h % 12 || 12;
    return `${displayHour}:${minutes} ${ampm}`;
}
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto max-w-3xl space-y-6 p-4 md:p-6">
            <!-- Header -->
            <div>
                <h1 class="text-2xl font-bold text-foreground">
                    {{ greeting }}, {{ userName }}
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ currentDate }}
                </p>
            </div>

            <!-- Today's Summary -->
            <div>
                <h2
                    class="mb-3 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    Today's Summary
                </h2>
                <div class="grid grid-cols-2 gap-3">
                    <div
                        v-for="type in typeCounts"
                        :key="type.id"
                        class="rounded-xl border bg-white p-4 shadow-sm"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex size-10 items-center justify-center rounded-full"
                                :class="getColorClasses(type.color).bg"
                            >
                                <DynamicIcon
                                    :name="type.icon"
                                    :size="20"
                                    :class="
                                        getColorClasses(type.color).icon
                                    "
                                />
                            </div>
                            <div>
                                <p class="text-3xl font-bold text-foreground">
                                    {{ type.today_count }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ type.name }} Today
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="rounded-xl border bg-white p-4 shadow-sm">
                        <div class="flex items-center gap-3">
                            <div>
                                <p class="text-3xl font-bold text-foreground">
                                    {{ totalThisYear }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Total This Year
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="rounded-xl border bg-white p-4 shadow-sm">
                        <div class="flex items-center gap-3">
                            <div
                                class="flex size-10 items-center justify-center rounded-full bg-blue-100"
                            >
                                <Users class="size-5 text-blue-600" />
                            </div>
                            <div>
                                <p class="text-3xl font-bold text-foreground">
                                    {{ team ?? '-' }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    My Team
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div>
                <h2
                    class="mb-3 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                >
                    Recent Activity
                </h2>
                <div class="space-y-3">
                    <template v-if="recentActivity.length === 0">
                        <div
                            class="rounded-xl border bg-white px-4 py-8 text-center text-sm text-muted-foreground"
                        >
                            No recent activity
                        </div>
                    </template>
                    <div
                        v-for="entry in recentActivity"
                        :key="entry.id"
                        class="rounded-xl border bg-white p-4 shadow-sm"
                    >
                        <div class="flex items-start justify-between">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs text-muted-foreground">
                                    {{ entry.doc_number }}
                                </p>
                                <p
                                    v-if="entry.custom_fields_summary"
                                    class="text-base font-semibold text-foreground"
                                >
                                    {{ entry.custom_fields_summary }}
                                </p>
                            </div>
                            <span
                                class="ml-2 inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-semibold text-white"
                                :class="
                                    getColorClasses(entry.type_color).bg
                                "
                                :style="{
                                    color: getColorClasses(entry.type_color).icon.replace('text-', '').length > 0
                                        ? undefined
                                        : '#64748b',
                                }"
                            >
                                <span
                                    :class="
                                        getColorClasses(entry.type_color).icon
                                    "
                                    class="text-xs font-semibold"
                                >
                                    {{ entry.type_name }}
                                </span>
                            </span>
                        </div>
                        <div
                            class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground"
                        >
                            <span
                                v-if="entry.time"
                                class="flex items-center gap-1"
                            >
                                <Clock class="size-3" />
                                {{ formatTime(entry.time) }}
                            </span>
                            <span
                                v-if="entry.location"
                                class="flex items-center gap-1"
                            >
                                <MapPin class="size-3" />
                                {{ entry.location }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
