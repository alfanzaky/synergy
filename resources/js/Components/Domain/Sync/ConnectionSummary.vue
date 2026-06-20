<script setup>
import { Link } from '@inertiajs/vue3';
import { Search, ShieldCheck } from 'lucide-vue-next';

defineProps({
    portfolio: { type: Object, required: true },
    liveStats: { type: Object, required: true },
    diagnosticsUrl: String,
    lastPayloadStatus: { type: String, required: true },
    connectionHeadline: { type: String, required: true },
    statusClass: { type: Function, required: true },
    formatDateTime: { type: Function, required: true },
});
</script>

<template>
    <section class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1.3fr)_minmax(320px,0.7fr)]">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Connection summary</p>
                    <h2 class="mt-2 text-xl font-black text-slate-950 dark:text-white">{{ portfolio.name }}</h2>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex rounded-full border px-3 py-1 text-[10px] font-black uppercase tracking-widest"
                            :class="statusClass(portfolio.connection_status)"
                        >
                            {{ portfolio.connection_status }}
                        </span>
                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                            Last sync: {{ liveStats.last_sync_at ? formatDateTime(liveStats.last_sync_at) : 'Never' }}
                        </span>
                    </div>
                </div>

                <Link
                    :href="diagnosticsUrl || route('sync.diagnostics', { portfolio_id: portfolio.id })"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-slate-950 px-4 text-xs font-black uppercase tracking-widest text-white hover:bg-black dark:bg-white dark:text-slate-950"
                >
                    <Search class="h-4 w-4" />
                    Open Diagnostics
                </Link>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Total trades</p>
                    <p class="mt-2 text-2xl font-black text-slate-950 dark:text-white">{{ liveStats.total_trades || 0 }}</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Last payload</p>
                    <p class="mt-2 text-sm font-black text-slate-950 dark:text-white">{{ lastPayloadStatus }}</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Current state</p>
                    <p class="mt-2 text-sm font-black text-slate-950 dark:text-white">{{ connectionHeadline }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-6 dark:border-indigo-500/20 dark:bg-indigo-500/10">
            <div class="flex items-start gap-3">
                <ShieldCheck class="mt-0.5 h-5 w-5 text-indigo-600 dark:text-indigo-300" />
                <div>
                    <p class="text-sm font-black text-indigo-950 dark:text-indigo-100">Token stays hidden by default</p>
                    <p class="mt-2 text-sm text-indigo-700 dark:text-indigo-200">
                        Reveal is audited and throttled. Copy is available only after you reveal the token.
                    </p>
                </div>
            </div>
        </div>
    </section>
</template>
