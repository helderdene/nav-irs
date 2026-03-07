import { router } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import type { ComputedRef } from 'vue';
import { computed, nextTick, reactive, watch } from 'vue';

export type UseTableFiltersReturn = {
    filters: Record<string, string | null>;
    hasActiveFilters: ComputedRef<boolean>;
    clearFilters: () => void;
};

export function useTableFilters(
    baseUrl: string,
    initialFilters: Record<string, string | null>,
    options?: {
        sortKey?: string;
        sortDirection?: string;
    },
): UseTableFiltersReturn {
    const filters = reactive<Record<string, string | null>>({
        ...initialFilters,
    });

    const hasActiveFilters = computed(() =>
        Object.values(filters).some((v) => v !== null && v !== ''),
    );

    function buildParams(): Record<string, string> {
        const params: Record<string, string> = {};

        for (const [key, value] of Object.entries(filters)) {
            if (value !== null && value !== '') {
                params[key] = value;
            }
        }

        if (options?.sortKey) {
            params.sort = options.sortKey;
        }
        if (options?.sortDirection) {
            params.direction = options.sortDirection;
        }

        return params;
    }

    function visit(): void {
        router.get(baseUrl, buildParams(), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    const debouncedVisit = useDebounceFn(visit, 300);

    watch(
        () => ({ ...filters }),
        (_newVal, oldVal) => {
            if (!oldVal) {
                return;
            }

            const changedKey = Object.keys(filters).find(
                (key) =>
                    filters[key] !==
                    (oldVal as Record<string, string | null>)[key],
            );

            if (changedKey && initialFilters[changedKey] !== undefined) {
                const filterType =
                    changedKey === 'search' ? 'search' : 'immediate';

                if (filterType === 'search') {
                    debouncedVisit();
                } else {
                    nextTick(() => visit());
                }
            } else {
                debouncedVisit();
            }
        },
        { deep: true },
    );

    function clearFilters(): void {
        for (const key of Object.keys(filters)) {
            filters[key] = null;
        }
    }

    return {
        filters,
        hasActiveFilters,
        clearFilters,
    };
}
