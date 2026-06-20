<script setup>
import { Link } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';

defineProps({
    hasPortfolio: Boolean,
    diagnosticsUrl: String,
});
</script>

<template>
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="text-xs font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">
                MT5 Connection Center
            </p>
            <h1 class="mt-1 text-2xl font-black tracking-tight text-gray-950 dark:text-white">
                Connect MetaTrader 5 to Ultrader
            </h1>
            <p class="mt-2 max-w-3xl text-sm text-slate-500 dark:text-slate-400">
                UltraSync separates first account bootstrap, lightweight live updates, and on-demand symbol specs so MT5 sends the right data at the right time.
            </p>
        </div>

        <Link
            v-if="hasPortfolio"
            :href="diagnosticsUrl || route('sync.diagnostics')"
            class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-black uppercase tracking-widest text-slate-700 hover:border-indigo-200 hover:text-indigo-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300"
        >
            <Search class="h-4 w-4" />
            Open Diagnostics
        </Link>
    </div>
</template>
