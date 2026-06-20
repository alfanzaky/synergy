<script setup>
import { computed } from 'vue';
import { Gauge, Repeat2, WalletCards } from 'lucide-vue-next';

const props = defineProps({
    profile: {
        type: Object,
        required: true,
    },
    portfolio: {
        type: Object,
        default: null,
    },
});

const numberValue = (value) => {
    const number = Number(value);
    return Number.isFinite(number) ? number : null;
};

const balance = computed(() => numberValue(props.portfolio?.balance));

const formatMoney = (value) => {
    const number = numberValue(value);

    if (number === null) {
        return '-';
    }

    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: props.portfolio?.currency || 'USD',
        maximumFractionDigits: 2,
    }).format(number);
};

const budgetAmount = (percentage) => {
    const percent = numberValue(percentage);

    if (balance.value === null || percent === null) {
        return null;
    }

    return (percent / 100) * balance.value;
};

const riskPerTradeAmount = computed(() => budgetAmount(props.profile.risk_per_trade_percent));
const maxDailyLossAmount = computed(() => budgetAmount(props.profile.max_daily_loss_percent));
const maxWeeklyLossAmount = computed(() => budgetAmount(props.profile.max_weekly_loss_percent));
const maxOpenRiskAmount = computed(() => budgetAmount(props.profile.max_open_risk_percent));

const dailyPlanCount = computed(() => {
    const risk = numberValue(props.profile.risk_per_trade_percent);
    const daily = numberValue(props.profile.max_daily_loss_percent);

    if (!risk || !daily || risk <= 0) {
        return '-';
    }

    return Math.max(0, Math.floor(daily / risk));
});

const items = computed(() => [
    { label: 'Allowed risk per trade', value: formatMoney(riskPerTradeAmount.value) },
    { label: 'Daily limit amount', value: formatMoney(maxDailyLossAmount.value) },
    { label: 'Weekly limit amount', value: formatMoney(maxWeeklyLossAmount.value) },
    { label: 'Max open exposure', value: formatMoney(maxOpenRiskAmount.value) },
]);
</script>

<template>
    <section class="rounded-3xl border border-slate-100 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 dark:text-slate-500">
                    Portfolio Budget
                </p>
                <h2 class="mt-2 text-lg font-black text-slate-900 dark:text-white">
                    Risk limits in account value
                </h2>
            </div>
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                <WalletCards class="h-5 w-5" :stroke-width="2.5" />
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div
                v-for="item in items"
                :key="item.label"
                class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/40"
            >
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 dark:text-slate-500">
                    {{ item.label }}
                </p>
                <p class="mt-2 text-lg font-black text-slate-900 dark:text-white">
                    {{ item.value }}
                </p>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-4 text-indigo-800 dark:border-indigo-900/50 dark:bg-indigo-950/30 dark:text-indigo-200">
                <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest">
                    <Repeat2 class="h-4 w-4" :stroke-width="2.5" />
                    Daily tolerance
                </div>
                <p class="mt-2 text-sm font-bold leading-6">
                    About {{ dailyPlanCount }} full-risk plan<span v-if="dailyPlanCount !== 1">s</span> before the daily limit.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4 text-slate-700 dark:border-slate-800 dark:bg-slate-950/40 dark:text-slate-300">
                <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-slate-400 dark:text-slate-500">
                    <Gauge class="h-4 w-4" :stroke-width="2.5" />
                    Scope
                </div>
                <p class="mt-2 text-sm font-bold leading-6">
                    This page controls portfolio rules. Entry levels stay in Trade Planner.
                </p>
            </div>
        </div>
    </section>
</template>
