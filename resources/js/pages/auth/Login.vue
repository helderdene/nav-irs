<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import {
    AlertCircle as AlertCircleIcon,
    Lock as LockIcon,
    LogIn as LogInIcon,
    User as UserIcon,
} from 'lucide-vue-next';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <div>
        <Head title="Sign in" />
        <div
            class="fixed inset-0 flex flex-col items-center justify-center bg-[#0a1628] px-4"
        >
            <!-- Main content container -->
            <div class="w-full max-w-sm">
                <!-- Header: city seal + title -->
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

                <!-- Status message if present -->
                <div
                    v-if="status"
                    class="mb-4 rounded-lg border border-green-600/30 bg-green-600/[0.12] px-3 py-2.5 text-center text-[12.5px] text-green-300"
                >
                    {{ status }}
                </div>

                <!-- Frosted glass card -->
                <div
                    class="rounded-2xl border border-white/[0.08] bg-white/[0.05] p-6 shadow-2xl backdrop-blur-md"
                >
                    <Form
                        v-bind="store.form()"
                        :reset-on-success="['password']"
                        v-slot="{ errors, processing }"
                        class="space-y-5"
                    >
                        <!-- Error message (combined username/password) -->
                        <div
                            v-if="errors.username || errors.password"
                            class="flex items-center gap-2 rounded-lg border border-red-600/30 bg-red-600/[0.12] px-3 py-2.5 text-[12.5px] text-red-300"
                        >
                            <AlertCircleIcon class="size-3.5 shrink-0" />
                            <span>{{
                                errors.username || errors.password
                            }}</span>
                        </div>

                        <!-- Username field with leading icon -->
                        <div>
                            <label
                                for="username"
                                class="mb-1.5 block text-xs font-medium text-white/50"
                                >Username</label
                            >
                            <div class="relative">
                                <UserIcon
                                    class="pointer-events-none absolute top-1/2 left-3 size-[15px] -translate-y-1/2 text-white/25"
                                />
                                <Input
                                    id="username"
                                    type="text"
                                    name="username"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="e.g. maria.admin"
                                    class="h-10 rounded-[9px] border-white/10 bg-white/[0.06] pl-10 text-[13.5px] text-white placeholder:text-white/30 focus-visible:border-blue-500/60 focus-visible:bg-blue-500/[0.08] focus-visible:ring-blue-500/20"
                                />
                            </div>
                        </div>

                        <!-- Password field with leading icon -->
                        <div>
                            <label
                                for="password"
                                class="mb-1.5 block text-xs font-medium text-white/50"
                                >Password</label
                            >
                            <div class="relative">
                                <LockIcon
                                    class="pointer-events-none absolute top-1/2 left-3 size-[15px] -translate-y-1/2 text-white/25"
                                />
                                <Input
                                    id="password"
                                    type="password"
                                    name="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Enter password"
                                    class="h-10 rounded-[9px] border-white/10 bg-white/[0.06] pl-10 text-[13.5px] text-white placeholder:text-white/30 focus-visible:border-blue-500/60 focus-visible:bg-blue-500/[0.08] focus-visible:ring-blue-500/20"
                                />
                            </div>
                        </div>

                        <!-- Remember me checkbox -->
                        <div class="flex items-center">
                            <label
                                for="remember"
                                class="flex items-center gap-2.5 text-[13px] text-white/50 select-none"
                            >
                                <Checkbox id="remember" name="remember" />
                                <span>Remember me</span>
                            </label>
                        </div>

                        <!-- Gradient submit button -->
                        <button
                            type="submit"
                            :disabled="processing"
                            class="flex w-full items-center justify-center gap-2 rounded-[9px] bg-gradient-to-br from-blue-600 to-blue-700 px-4 py-3 text-sm font-bold text-white shadow-[0_4px_16px_rgba(37,99,235,0.35)] transition-all hover:-translate-y-px hover:shadow-[0_6px_24px_rgba(37,99,235,0.45)] disabled:opacity-50 disabled:hover:translate-y-0"
                        >
                            <Spinner v-if="processing" class="text-white" />
                            <LogInIcon v-else class="size-[15px]" />
                            Sign In
                        </button>
                    </Form>
                </div>

                <a
                    href="/track"
                    class="mt-3 block text-center text-sm text-white/40 transition-colors hover:text-white/60"
                >
                    Track your report
                </a>
            </div>

            <!-- Footer -->
            <p class="mt-8 text-center text-xs text-white/20">
                CCTV-MES &middot; Navotas City Government &middot; 2026
            </p>
        </div>
    </div>
</template>
