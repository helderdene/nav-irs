<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted } from 'vue';
import { Toaster } from 'vue-sonner';
import 'vue-sonner/style.css';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import FloatingActionButton from '@/components/FloatingActionButton.vue';
import { useFlashMessages } from '@/composables/useFlashMessages';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

useFlashMessages();

const page = usePage();
const authRoles = computed(() => (page.props.auth as { roles: string[] }).roles);
const isViewer = computed(() => authRoles.value.includes('viewer'));

function handleKeydown(e: KeyboardEvent): void {
    if ((e.metaKey || e.ctrlKey) && e.key === 'n') {
        if (page.url.startsWith('/incidents/create')) {
            return;
        }
        if (isViewer.value) {
            return;
        }
        e.preventDefault();
        router.visit('/incidents/create');
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="overflow-x-hidden">
            <AppSidebarHeader :breadcrumbs="breadcrumbs">
                <template #actions>
                    <slot name="actions" />
                </template>
            </AppSidebarHeader>
            <slot />
        </AppContent>
    </AppShell>
    <FloatingActionButton />
    <Toaster position="top-right" :duration="5000" close-button rich-colors />
</template>
