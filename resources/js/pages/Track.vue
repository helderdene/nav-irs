<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle as AlertCircleIcon,
    Search as SearchIcon,
} from 'lucide-vue-next';
import { lookup } from '@/actions/App/Http/Controllers/TrackController';
import StatusBadge from '@/components/StatusBadge.vue';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import GuestLayout from '@/layouts/GuestLayout.vue';

defineOptions({ layout: GuestLayout });

defineProps<{
    ticket?: {
        tracking_number: string;
        status: string;
        incident_type_label: string;
        created_at: string;
        updated_at: string;
    };
}>();

const form = useForm({ code: '' });

function submit() {
    form.post(lookup().url, { preserveScroll: true });
}

function handleInput(e: Event) {
    form.code = (e.target as HTMLInputElement).value.toUpperCase();
}

function checkAnother() {
    router.visit('/track');
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
}

function formatDateTime(iso: string): string {
    return new Date(iso).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}
</script>

<template>
    <div>
        <Head title="Track Report" />
        <div
            class="fixed inset-0 flex flex-col items-center justify-center bg-[#0a1628] px-4"
        >
            <div class="w-full max-w-sm">
                <!-- Header: seal + title + subtitle -->
                <div class="mb-8 flex flex-col items-center text-center">
                    <img
                        src="/images/navotas-seal.png"
                        alt="Navotas City Seal"
                        class="mb-4 h-20 w-20 object-contain drop-shadow-[0_4px_20px_rgba(37,99,235,0.4)]"
                    />
                    <h1 class="text-2xl font-bold tracking-tight text-white">
                        CCTV-MES
                    </h1>
                    <p
                        class="mt-1 font-mono text-xs tracking-widest text-white/40"
                    >
                        NAVOTAS CITY MONITORING SYSTEM
                    </p>
                </div>

                <!-- Frosted glass card -->
                <div
                    class="rounded-2xl border border-white/[0.08] bg-white/[0.05] p-6 shadow-2xl backdrop-blur-md"
                >
                    <!-- STATE 1: Input form (when no ticket prop) -->
                    <template v-if="!ticket">
                        <form @submit.prevent="submit" class="space-y-5">
                            <!-- Error alert -->
                            <div
                                v-if="form.errors.code"
                                class="flex items-center gap-2 rounded-lg border border-red-600/30 bg-red-600/[0.12] px-3 py-2.5 text-[12.5px] text-red-300"
                            >
                                <AlertCircleIcon class="size-3.5 shrink-0" />
                                <span>{{ form.errors.code }}</span>
                            </div>

                            <!-- Tracking number input with NVT- prefix -->
                            <div>
                                <label
                                    for="code"
                                    class="mb-1.5 block text-xs font-medium text-white/50"
                                    >Tracking Number</label
                                >
                                <div class="relative">
                                    <span
                                        class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 font-mono text-[13.5px] text-white/50"
                                        >NVT-</span
                                    >
                                    <Input
                                        id="code"
                                        type="text"
                                        name="code"
                                        :model-value="form.code"
                                        maxlength="6"
                                        required
                                        autocomplete="off"
                                        placeholder="XXXXXX"
                                        class="h-10 rounded-[9px] border-white/10 bg-white/[0.06] pl-14 font-mono text-[13.5px] text-white uppercase placeholder:text-white/30 focus-visible:border-blue-500/60 focus-visible:bg-blue-500/[0.08] focus-visible:ring-blue-500/20"
                                        @input="handleInput"
                                    />
                                </div>
                            </div>

                            <!-- Track Report button -->
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="flex w-full items-center justify-center gap-2 rounded-[9px] bg-gradient-to-br from-blue-600 to-blue-700 px-4 py-3 text-sm font-bold text-white shadow-[0_4px_16px_rgba(37,99,235,0.35)] transition-all hover:-translate-y-px hover:shadow-[0_6px_24px_rgba(37,99,235,0.45)] disabled:opacity-50 disabled:hover:translate-y-0"
                            >
                                <Spinner
                                    v-if="form.processing"
                                    class="text-white"
                                />
                                <SearchIcon v-else class="size-[15px]" />
                                Track Report
                            </button>
                        </form>
                    </template>

                    <!-- STATE 2: Result display (when ticket prop exists) -->
                    <template v-else>
                        <div class="space-y-4">
                            <!-- Tracking number heading -->
                            <h2 class="font-mono text-lg font-bold text-white">
                                {{ ticket.tracking_number }}
                            </h2>

                            <!-- Status badge -->
                            <div>
                                <p class="mb-1 text-xs text-white/50">Status</p>
                                <StatusBadge :status="ticket.status" />
                            </div>

                            <!-- Incident Type -->
                            <div>
                                <p class="mb-1 text-xs text-white/50">
                                    Incident Type
                                </p>
                                <p class="text-sm text-white">
                                    {{ ticket.incident_type_label }}
                                </p>
                            </div>

                            <!-- Date Reported -->
                            <div>
                                <p class="mb-1 text-xs text-white/50">
                                    Date Reported
                                </p>
                                <p class="text-sm text-white">
                                    {{ formatDate(ticket.created_at) }}
                                </p>
                            </div>

                            <!-- Last Updated -->
                            <div>
                                <p class="mb-1 text-xs text-white/50">
                                    Last Updated
                                </p>
                                <p class="text-sm text-white">
                                    {{ formatDateTime(ticket.updated_at) }}
                                </p>
                            </div>

                            <!-- Check Another Report link -->
                            <button
                                type="button"
                                class="mt-2 w-full text-center text-sm text-white/50 underline-offset-4 transition-colors hover:text-white hover:underline"
                                @click="checkAnother"
                            >
                                Check Another Report
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Footer -->
            <p class="mt-8 text-center text-xs text-white/20">
                CCTV-MES &middot; Navotas City Government &middot; 2026
            </p>
        </div>
    </div>
</template>
