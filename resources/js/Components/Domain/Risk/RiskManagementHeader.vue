<script setup>
import { computed } from 'vue';
import { ShieldCheck, SlidersHorizontal, Wallet } from 'lucide-vue-next';

const props = defineProps({
    portfolio: {
        type: Object,
        default: null,
    },
    profile: {
        type: Object,
        default: null,
    },
});

const formatMoney = (value) => {
    const number = Number(value);

    if (!Number.isFinite(number)) {
        return '-';
    }

    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: props.portfolio?.currency || 'USD',
        maximumFractionDigits: 2,
    }).format(number);
};

const formattedBalance = computed(() => formatMoney(props.portfolio?.balance));

const riskPerTrade = computed(() => {
    const value = Number(props.profile?.risk_per_trade_percent);

    if (!Number.isFinite(value)) {
        return '-';
    }

    return `${value.toFixed(2)}% risk/trade`;
});
</script>

<template>
    <div class="sticky -top-6 z-30 -mx-6 -mt-6 mb-8 flex h-[72px] items-center justify-between border-b border-gray-100 bg-white/70 px-4 shadow-[0_1px_3px_rgba(0,0,0,0.05)] backdrop-blur-xl transition-all duration-300 dark:border-slate-800 dark:bg-slate-950/70 sm:px-6">
        <div class="flex min-w-0 items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 shadow-lg shadow-indigo-100 dark:shadow-indigo-950/30">
                <ShieldCheck class="h-5 w-5 text-white" :stroke-width="2.5" />
            </div>
            <div class="min-w-0">
                <h1 class="truncate text-sm font-bold leading-none text-gray-900 dark:text-white">
                    Risk Management
                </h1>
                <p class="mt-1.5 truncate text-[10px] font-bold uppercase leading-none tracking-widest text-gray-400 dark:text-slate-500">
                    Portfolio Risk Rules
                </p>
            </div>
        </div>

        <div v-if="portfolio" class="flex shrink-0 items-center gap-2 sm:gap-3">
            <div class="hidden items-center gap-2 rounded-2xl border border-slate-200/80 bg-white/80 px-3 py-2 shadow-sm dark:border-slate-800 dark:bg-slate-900/80 md:flex">
                <Wallet class="h-4 w-4 text-slate-400" />
                <div class="text-right leading-none">
                    <p class="max-w-[150px] truncate text-[11px] font-bold text-slate-700 dark:text-slate-200">
                        {{ portfolio.name }}
                    </p>
                    <p class="mt-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">
                        {{ formattedBalance }}
                    </p>
                </div>
            </div>

            <div class="inline-flex items-center gap-2 rounded-2xl border border-indigo-100 bg-indigo-50 px-3 py-2 text-[10px] font-black uppercase tracking-widest text-indigo-700 dark:border-indigo-900/50 dark:bg-indigo-950/30 dark:text-indigo-300">
                <SlidersHorizontal class="h-3.5 w-3.5" :stroke-width="2.5" />
                <span class="hidden sm:inline">{{ riskPerTrade }}</span>
                <span class="sm:hidden">Rules</span>
            </div>
        </div>

        <div v-else class="text-[11px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">
            No portfolio
        </div>
    </div>
</template>
