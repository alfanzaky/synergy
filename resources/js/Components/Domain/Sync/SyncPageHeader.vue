<script setup>
import { Link } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';

defineProps({
    hasPortfolio: Boolean,
    diagnosticsUrl: String,
});
</script>

<template>
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <p class="text-xs font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">
                    MT5 Connection Center
                </p>
                <h1 class="mt-1 text-2xl font-black tracking-tight text-gray-950 dark:text-white">
                    Setup UltraSync in one guided flow
                </h1>
                <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500 dark:text-slate-400">
                    Ikuti alurnya dari kiri ke kanan: pilih tujuan sync, download dan install EA, copy URL serta token, lalu verify sampai payload MT5 diterima.
                </p>
            </div>

            <Link
                v-if="hasPortfolio"
                :href="diagnosticsUrl || route('sync.diagnostics')"
                class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-black uppercase tracking-widest text-slate-700 hover:border-indigo-200 hover:text-indigo-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300"
            >
                <Search class="h-4 w-4" />
                Diagnostics
            </Link>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-3 md:grid-cols-4">
            <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-950/50">
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Step 1</p>
                <p class="mt-1 text-sm font-black text-slate-950 dark:text-white">Pilih mode sync</p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-950/50">
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Step 2</p>
                <p class="mt-1 text-sm font-black text-slate-950 dark:text-white">Install EA ke MT5</p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-950/50">
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Step 3</p>
                <p class="mt-1 text-sm font-black text-slate-950 dark:text-white">Copy URL dan token</p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-950/50">
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Step 4</p>
                <p class="mt-1 text-sm font-black text-slate-950 dark:text-white">Verify hasil sync</p>
            </div>
        </div>
    </div>
</template>
