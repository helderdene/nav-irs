<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed } from 'vue';

import type { PaginationData } from '@/types';

const props = withDefaults(
    defineProps<{
        pagination: PaginationData;
        baseUrl: string;
        currentFilters?: Record<string, string | null>;
    }>(),
    {
        currentFilters: () => ({}),
    },
);

const perPageOptions = [25, 50, 100];

function cleanFilters(): Record<string, string> {
    const clean: Record<string, string> = {};
    if (props.currentFilters) {
        for (const [key, value] of Object.entries(props.currentFilters)) {
            if (value !== null && value !== '') {
                clean[key] = value;
            }
        }
    }
    return clean;
}

function goToPage(page: number): void {
    router.get(
        props.baseUrl,
        { ...cleanFilters(), page, per_page: props.pagination.per_page },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function changePerPage(event: Event): void {
    const target = event.target as HTMLSelectElement;
    const perPage = Number(target.value);
    router.get(
        props.baseUrl,
        { ...cleanFilters(), page: 1, per_page: perPage },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

const visiblePages = computed(() => {
    const current = props.pagination.current_page;
    const last = props.pagination.last_page;
    const pages: (number | 'ellipsis')[] = [];

    if (last <= 5) {
        for (let i = 1; i <= last; i++) {
            pages.push(i);
        }
        return pages;
    }

    pages.push(1);

    if (current > 3) {
        pages.push('ellipsis');
    }

    const start = Math.max(2, current - 1);
    const end = Math.min(last - 1, current + 1);

    for (let i = start; i <= end; i++) {
        pages.push(i);
    }

    if (current < last - 2) {
        pages.push('ellipsis');
    }

    pages.push(last);

    return pages;
});
</script>

<template>
    <div
        class="flex flex-wrap items-center justify-between gap-4 border-t px-[18px] py-3 text-[13px]"
    >
        <!-- Record count -->
        <div class="text-muted-foreground">
            Showing
            <span class="font-medium text-foreground"
                >{{ pagination.from ?? 0 }}-{{ pagination.to ?? 0 }}</span
            >
            of
            <span class="font-medium text-foreground">{{
                pagination.total
            }}</span>
            records
        </div>

        <div class="flex items-center gap-4">
            <!-- Per-page selector -->
            <div class="flex items-center gap-2">
                <span class="text-xs text-muted-foreground">Rows per page</span>
                <select
                    :value="pagination.per_page"
                    class="h-[30px] rounded-[7px] border border-input bg-muted/30 px-2 text-[13px] outline-none focus:border-cctv-blue2 focus:bg-white"
                    @change="changePerPage"
                >
                    <option
                        v-for="opt in perPageOptions"
                        :key="opt"
                        :value="opt"
                    >
                        {{ opt }}
                    </option>
                </select>
            </div>

            <!-- Page buttons -->
            <nav class="flex items-center gap-1">
                <button
                    :disabled="pagination.current_page <= 1"
                    class="flex h-[30px] w-[30px] cursor-pointer items-center justify-center rounded-[7px] border bg-white transition-colors hover:border-cctv-blue2 disabled:cursor-not-allowed disabled:opacity-40"
                    @click="goToPage(pagination.current_page - 1)"
                >
                    <ChevronLeft class="size-4" />
                </button>

                <template v-for="(page, index) in visiblePages" :key="index">
                    <span
                        v-if="page === 'ellipsis'"
                        class="flex h-[30px] w-[30px] items-center justify-center text-muted-foreground"
                        >...</span
                    >
                    <button
                        v-else
                        :class="[
                            'flex h-[30px] w-[30px] cursor-pointer items-center justify-center rounded-[7px] font-mono text-[13px] transition-colors',
                            page === pagination.current_page
                                ? 'border border-cctv-blue bg-cctv-blue text-white'
                                : 'border bg-white hover:border-cctv-blue2',
                        ]"
                        @click="goToPage(page)"
                    >
                        {{ page }}
                    </button>
                </template>

                <button
                    :disabled="pagination.current_page >= pagination.last_page"
                    class="flex h-[30px] w-[30px] cursor-pointer items-center justify-center rounded-[7px] border bg-white transition-colors hover:border-cctv-blue2 disabled:cursor-not-allowed disabled:opacity-40"
                    @click="goToPage(pagination.current_page + 1)"
                >
                    <ChevronRight class="size-4" />
                </button>
            </nav>
        </div>
    </div>
</template>
