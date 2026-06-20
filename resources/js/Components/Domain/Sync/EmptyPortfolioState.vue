<script setup>
import { Link } from '@inertiajs/vue3';
import { Server } from 'lucide-vue-next';
</script>

<template>
    <div class="rounded-2xl border border-dashed border-slate-200 bg-white p-10 text-center shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
            <Server class="h-6 w-6" />
        </div>
        <h2 class="mt-5 text-xl font-black text-slate-950 dark:text-white">
            Create a portfolio before connecting MT5.
        </h2>
        <p class="mx-auto mt-3 max-w-xl text-sm text-slate-500 dark:text-slate-400">
            A portfolio represents the trading account that receives MT5 data. Create one first, then come back here to run account bootstrap and live sync.
        </p>
        <Link
            :href="route('portfolios.create')"
            class="mt-6 inline-flex h-11 items-center justify-center rounded-xl bg-indigo-600 px-5 text-sm font-bold text-white hover:bg-indigo-700"
        >
            Create Portfolio
        </Link>
    </div>
</template>
