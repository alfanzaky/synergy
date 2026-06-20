<script setup>
defineProps({
    summary: {
        type: Object,
        default: () => ({}),
    },
    pagination: {
        type: Object,
        default: () => ({}),
    },
});
</script>

<template>
    <section class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Known symbols</p>
            <p class="mt-3 text-3xl font-black text-slate-950 dark:text-white">{{ summary.total_symbols || pagination.total || 0 }}</p>
            <p class="mt-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                {{ summary.total_broker_specs || 0 }} broker specs · {{ summary.total_trade_symbols || 0 }} trade symbols.
            </p>
        </div>

        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-5 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10">
            <p class="text-[10px] font-black uppercase tracking-widest text-emerald-600 dark:text-emerald-300">Synced specs</p>
            <p class="mt-3 text-3xl font-black text-emerald-700 dark:text-emerald-200">{{ summary.synced_specs || 0 }}</p>
            <p class="mt-2 text-xs font-semibold text-emerald-700/80 dark:text-emerald-200/70">Ready for broker-aware calculations.</p>
        </div>

        <div class="rounded-2xl border border-rose-100 bg-rose-50 p-5 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10">
            <p class="text-[10px] font-black uppercase tracking-widest text-rose-600 dark:text-rose-300">Missing specs</p>
            <p class="mt-3 text-3xl font-black text-rose-700 dark:text-rose-200">{{ summary.missing_specs || 0 }}</p>
            <p class="mt-2 text-xs font-semibold text-rose-700/80 dark:text-rose-200/70">Trade symbols that still need MT5 specs.</p>
        </div>

        <div class="rounded-2xl border border-amber-100 bg-amber-50 p-5 shadow-sm dark:border-amber-500/20 dark:bg-amber-500/10">
            <p class="text-[10px] font-black uppercase tracking-widest text-amber-600 dark:text-amber-300">Stale specs</p>
            <p class="mt-3 text-3xl font-black text-amber-700 dark:text-amber-200">{{ summary.stale_specs || 0 }}</p>
            <p class="mt-2 text-xs font-semibold text-amber-700/80 dark:text-amber-200/70">Older than 30 days or never synced.</p>
        </div>
    </section>
</template>
