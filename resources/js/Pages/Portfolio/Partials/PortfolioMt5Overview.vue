<script setup>
import { Link } from '@inertiajs/vue3';
import { AlertCircle, BarChart3, Landmark, RadioTower, Search, Server, Settings2 } from 'lucide-vue-next';
import { useFormatter } from '@/Composables/useFormatter';

const props = defineProps({
    portfolio: {
        type: Object,
        required: true,
    },
    overview: {
        type: Object,
        required: true,
    },
});

const { formatDateTime } = useFormatter();

const statusClass = (status) => ({
    connected: 'bg-emerald-50 text-emerald-700 border-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/20',
    error: 'bg-rose-50 text-rose-700 border-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:border-rose-500/20',
    disconnected: 'bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
}[status] || 'bg-amber-50 text-amber-700 border-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/20');
</script>

<template>
    <div class="animate-in fade-in slide-in-from-bottom-2 duration-500 space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-300">
                        Portfolio MT5 Overview
                    </p>
                    <h2 class="mt-2 text-2xl font-black text-slate-950 dark:text-white">
                        {{ overview.portfolio_name || portfolio.name }}
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm text-slate-500 dark:text-slate-400">
                        This page summarizes the selected trading account. Setup, token reveal, and endpoint copy live in the MT5 Connection Center.
                    </p>
                </div>

                <span class="inline-flex w-fit rounded-full border px-3 py-1 text-[10px] font-black uppercase tracking-widest" :class="statusClass(overview.connection_status)">
                    {{ overview.connection_status || 'disconnected' }}
                </span>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                    <div class="flex items-center gap-2 text-slate-400">
                        <Server class="h-4 w-4" />
                        <p class="text-[10px] font-black uppercase tracking-widest">Account number</p>
                    </div>
                    <p class="mt-3 truncate text-sm font-black text-slate-950 dark:text-white">
                        {{ overview.account_number || 'Not configured' }}
                    </p>
                </div>

                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                    <div class="flex items-center gap-2 text-slate-400">
                        <RadioTower class="h-4 w-4" />
                        <p class="text-[10px] font-black uppercase tracking-widest">Last sync</p>
                    </div>
                    <p class="mt-3 truncate text-sm font-black text-slate-950 dark:text-white">
                        {{ overview.last_sync_at ? formatDateTime(overview.last_sync_at) : 'Never' }}
                    </p>
                </div>

                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                    <div class="flex items-center gap-2 text-slate-400">
                        <BarChart3 class="h-4 w-4" />
                        <p class="text-[10px] font-black uppercase tracking-widest">Total trades</p>
                    </div>
                    <p class="mt-3 text-sm font-black text-slate-950 dark:text-white">
                        {{ overview.total_trades || 0 }}
                    </p>
                </div>

                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                    <div class="flex items-center gap-2 text-slate-400">
                        <Settings2 class="h-4 w-4" />
                        <p class="text-[10px] font-black uppercase tracking-widest">Platform</p>
                    </div>
                    <p class="mt-3 truncate text-sm font-black text-slate-950 dark:text-white">
                        {{ portfolio.broker_platform || 'MT5' }}
                    </p>
                </div>
            </div>

            <div
                v-if="overview.last_sync_error"
                class="mt-5 rounded-xl border border-rose-100 bg-rose-50 p-4 dark:border-rose-500/20 dark:bg-rose-500/10"
            >
                <div class="flex items-start gap-3">
                    <AlertCircle class="mt-0.5 h-5 w-5 text-rose-600 dark:text-rose-300" />
                    <div>
                        <p class="text-sm font-black text-rose-800 dark:text-rose-100">Last sync error</p>
                        <p class="mt-1 text-sm font-medium text-rose-700 dark:text-rose-200">
                            {{ overview.last_sync_error }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <Link
                :href="overview.sync_center_url"
                class="rounded-2xl border border-indigo-100 bg-indigo-50 p-5 transition hover:border-indigo-300 dark:border-indigo-500/20 dark:bg-indigo-500/10"
            >
                <RadioTower class="h-5 w-5 text-indigo-600 dark:text-indigo-300" />
                <p class="mt-4 text-sm font-black text-indigo-950 dark:text-indigo-100">Open MT5 Connection Center</p>
                <p class="mt-2 text-sm text-indigo-700 dark:text-indigo-200">
                    Configure Live Sync EA or History Import for this portfolio.
                </p>
            </Link>

            <Link
                :href="overview.diagnostics_url"
                class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-indigo-200 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500/30"
            >
                <Search class="h-5 w-5 text-slate-500 dark:text-slate-300" />
                <p class="mt-4 text-sm font-black text-slate-950 dark:text-white">Open Diagnostics</p>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                    Inspect payload, account match, token status, queue state, and last error.
                </p>
            </Link>

            <Link
                :href="overview.balance_ledger_url"
                class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-emerald-200 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-500/30"
            >
                <Landmark class="h-5 w-5 text-slate-500 dark:text-slate-300" />
                <p class="mt-4 text-sm font-black text-slate-950 dark:text-white">Open Balance Ledger</p>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                    Audit every portfolio balance change from MT5, manual trades, overrides, and corrections.
                </p>
            </Link>
        </section>
    </div>
</template>
