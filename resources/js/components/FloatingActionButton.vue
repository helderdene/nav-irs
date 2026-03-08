<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage();
const isOnCreatePage = computed(() => page.url.startsWith('/incidents/create'));
const authRoles = computed(() => (page.props.auth as { roles: string[] }).roles);
const isViewer = computed(() => authRoles.value.includes('viewer'));

function navigateToCreate(): void {
    router.visit('/incidents/create');
}
</script>

<template>
    <button
        v-if="!isOnCreatePage && !isViewer"
        class="fixed right-7 bottom-7 z-50 flex cursor-pointer items-center gap-2 rounded-full bg-blue-600 px-5 py-3 font-semibold text-white shadow-lg transition-all hover:bg-blue-700 hover:shadow-xl"
        @click="navigateToCreate"
    >
        <Plus class="size-5" />
        <span>Log Incident</span>
    </button>
</template>
