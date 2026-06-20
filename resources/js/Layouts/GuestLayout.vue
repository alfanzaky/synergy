<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/Layout/ApplicationLogo.vue';
import PageLoader from '@/Components/Common/PageLoader.vue';
import { useLoadingState } from '@/Composables/useLoadingState';
import { Link } from '@inertiajs/vue3';

const { isPageLoading } = useLoadingState();
</script>

<template>
    <div class="flex min-h-screen bg-slate-950 font-sans antialiased selection:bg-indigo-500/30 selection:text-indigo-200">
        <!-- Global Page Loader Component -->
        <PageLoader :show="isPageLoading" />

        <!-- Background Side (Hidden on Mobile) -->
        <div class="hidden lg:relative lg:flex lg:w-1/2 items-center justify-center overflow-hidden">
            <img 
                src="/images/auth-bg.png" 
                class="absolute inset-0 h-full w-full object-cover brightness-[0.4] contrast-125"
                alt="UltraTrader Background"
            />
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-transparent"></div>
            
            <div class="relative z-10 px-12 text-center">
                <div class="mb-8 flex justify-center">
                    <Link href="/">
                        <div class="flex items-center gap-3">
                            <ApplicationLogo class="h-16 w-16 fill-indigo-500 drop-shadow-[0_0_15px_rgba(99,102,241,0.5)]" />
                            <span class="text-3xl font-bold tracking-tight text-white italic">ULTRA<span class="text-indigo-400">TRADER</span></span>
                        </div>
                    </Link>
                </div>
                <h1 class="mb-6 text-4xl font-extrabold text-white">
                    Master Your Trades with <span class="bg-gradient-to-r from-indigo-400 to-violet-400 bg-clip-text text-transparent italic">Zero Lag</span>.
                </h1>
                <p class="mx-auto max-w-md text-lg leading-relaxed text-slate-300">
                    Real-time synchronization with MetaTrader 5. Experience precision journaling and advanced analytics designed for professional traders.
                </p>
            </div>

            <!-- Decorative Elements -->
            <div class="absolute bottom-10 left-10 h-32 w-32 rounded-full bg-indigo-600/10 blur-3xl"></div>
            <div class="absolute top-10 right-10 h-32 w-32 rounded-full bg-violet-600/10 blur-3xl"></div>
        </div>

        <!-- Form Side -->
        <div class="flex w-full flex-col justify-center px-6 py-12 lg:w-1/2 lg:px-20 xl:px-32">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-10 lg:hidden">
                    <Link href="/" class="flex items-center justify-center gap-3">
                        <ApplicationLogo class="h-12 w-12 fill-indigo-500" />
                        <span class="text-2xl font-bold tracking-tight text-white italic">ULTRA<span class="text-indigo-400">TRADER</span></span>
                    </Link>
                </div>

                <div class="rounded-2xl border border-slate-800 bg-slate-900/40 p-8 shadow-2xl backdrop-blur-xl sm:p-10">
                    <slot />
                </div>
                
                <p class="mt-10 text-center text-sm text-slate-500">
                    &copy; 2026 UltraTrader Pro. All rights reserved.
                </p>
            </div>
        </div>
    </div>
</template>
