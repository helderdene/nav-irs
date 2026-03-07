import type { SortingState } from '@tanstack/vue-table';

export type { SortingState };

export type FilterConfig = {
    key: string;
    type: 'search' | 'select' | 'date';
    label: string;
    placeholder?: string;
    options?: { value: string; label: string }[];
};

export type PaginationData = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
};

export type PhotoSlot = {
    key: string;
    label: string;
};
