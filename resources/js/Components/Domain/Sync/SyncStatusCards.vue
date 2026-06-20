<script setup>
import { RefreshCw } from 'lucide-vue-next';

defineProps({
    portfolio: { type: Object, required: true },
    liveStats: { type: Object, required: true },
    bootstrapProgress: { type: String, required: true },
    symbolSpecsSession: Object,
    symbolSpecsRequired: { type: Array, default: () => [] },
    isForceResyncing: Boolean,
    forceResyncUrl: String,
    forceResyncMessage: String,
    statusClass: { type: Function, required: true },
    formatDateTime: { type: Function, required: true },
});

const emit = defineEmits(['force-resync']);
</script>

<template>
    <section class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Account Bootstrap Sync</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span
                    class="inline-flex rounded-full border px-3 py-1 text-[10px] font-black uppercase tracking-widest"
                    :class="statusClass(liveStats.mt5_sync_status)"
                >
                    {{ liveStats.mt5_sync_status || 'pending_bootstrap' }}
                </span>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ bootstrapProgress }}</span>
            </div>
            <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">
                Imports account snapshot, identity, open positions, pending orders, history deals, deposits, withdrawals, and reconstructed closed trades once per account.
            </p>
            <button
                type="button"
                class="mt-4 inline-flex h-9 items-center justify-center gap-2 rounded-xl border border-amber-200 px-3 text-xs font-black uppercase tracking-widest text-amber-700 hover:bg-amber-50 disabled:cursor-not-allowed disabled:opacity-60 dark:border-amber-500/30 dark:text-amber-300 dark:hover:bg-amber-500/10"
                :disabled="isForceResyncing || !forceResyncUrl"
                @click="emit('force-resync')"
            >
                <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': isForceResyncing }" />
                Force Resync
            </button>
            <p v-if="forceResyncMessage" class="mt-3 text-xs font-semibold text-slate-500 dark:text-slate-400">
                {{ forceResyncMessage }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Live Incremental Sync</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span
                    class="inline-flex rounded-full border px-3 py-1 text-[10px] font-black uppercase tracking-widest"
                    :class="statusClass(portfolio.connection_status)"
                >
                    {{ portfolio.connection_status }}
                </span>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                    Cursor: {{ portfolio.last_synced_deal_ticket || 'waiting' }}
                </span>
            </div>
            <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">
                Keeps account state, open positions, active pending orders, and new deals current after bootstrap finishes.
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Symbol Specs Sync</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <span
                    class="inline-flex rounded-full border px-3 py-1 text-[10px] font-black uppercase tracking-widest"
                    :class="statusClass(liveStats.symbol_specs_status)"
                >
                    {{ liveStats.symbol_specs_status || 'pending' }}
                </span>
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                    {{ symbolSpecsSession?.completed_at ? `Last synced ${formatDateTime(symbolSpecsSession.completed_at)}` : 'Lazy/on-demand' }}
                </span>
            </div>
            <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">
                Specs are synced separately only when symbols are missing or stale, so bootstrap stays focused on account and trade data.
            </p>
            <p v-if="symbolSpecsRequired.length" class="mt-3 text-xs font-bold text-amber-700 dark:text-amber-300">
                Needed: {{ symbolSpecsRequired.join(', ') }}
            </p>
        </div>
    </section>
</template>
