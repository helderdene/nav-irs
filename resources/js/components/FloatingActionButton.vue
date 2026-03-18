<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { computed } from 'vue';

import type { SidebarCategory, SidebarType } from '@/types/incident';

const page = usePage();
const isOnCreatePage = computed(() => page.url.startsWith('/incidents/create'));
const authRoles = computed(
    () => (page.props.auth as { roles: string[] }).roles,
);
const isViewer = computed(() => authRoles.value.includes('viewer'));

const listingSlug = computed(() => {
    const match = page.url.match(/^\/incidents\/([a-z0-9-]+)$/);
    return match ? match[1] : null;
});

const listingTypeName = computed(() => {
    if (!listingSlug.value) {
        return null;
    }
    const cats =
        (page.props.sidebarCategories as SidebarCategory[] | null) ?? [];
    for (const cat of cats) {
        const found = cat.incident_types?.find(
            (t: SidebarType) => t.slug === listingSlug.value,
        );
        if (found) {
            return found.name;
        }
    }
    return null;
});

const fabLabel = computed(() =>
    listingTypeName.value
        ? `New ${listingTypeName.value}`
        : 'Log Incident',
);

function navigateToCreate(): void {
    if (listingSlug.value) {
        router.visit('/incidents/create?type=' + listingSlug.value);
    } else {
        router.visit('/incidents/create');
    }
}
</script>

<template>
    <button
        v-if="!isOnCreatePage && !isViewer"
        class="fixed right-7 bottom-7 z-50 flex cursor-pointer items-center gap-2 rounded-full bg-blue-600 px-5 py-3 font-semibold text-white shadow-lg transition-all hover:bg-blue-700 hover:shadow-xl"
        @click="navigateToCreate"
    >
        <Plus class="size-5" />
        <span>{{ fabLabel }}</span>
    </button>
</template>
