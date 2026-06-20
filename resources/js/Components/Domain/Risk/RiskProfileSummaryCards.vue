<script setup>
import { computed } from 'vue';
import { CalendarDays, Layers3, Target, TrendingDown } from 'lucide-vue-next';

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

const formatPercent = (value) => {
    const number = numberValue(value);
    return number === null ? '-' : `${number.toFixed(2)}%`;
};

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

const calculateNominal = (percentage) => {
    const balance = numberValue(props.portfolio?.balance);
    const percent = numberValue(percentage);

    if (balance === null || percent === null) {
        return '-';
    }

    return formatMoney((percent / 100) * balance);
};

const cards = computed(() => [
    {
        label: 'Risk / Trade',
        helper: 'Single plan limit',
        percent: formatPercent(props.profile.risk_per_trade_percent),
        nominal: calculateNominal(props.profile.risk_per_trade_percent),
        icon: Target,
        tone: 'text-indigo-600 bg-indigo-50 dark:text-indigo-300 dark:bg-indigo-950/40',
    },
    {
        label: 'Daily Loss',
        helper: 'Stop trading today',
        percent: formatPercent(props.profile.max_daily_loss_percent),
        nominal: calculateNominal(props.profile.max_daily_loss_percent),
        icon: TrendingDown,
        tone: 'text-amber-600 bg-amber-50 dark:text-amber-300 dark:bg-amber-950/40',
    },
    {
        label: 'Weekly Loss',
        helper: 'Weekly guardrail',
        percent: formatPercent(props.profile.max_weekly_loss_percent),
        nominal: calculateNominal(props.profile.max_weekly_loss_percent),
        icon: CalendarDays,
        tone: 'text-rose-600 bg-rose-50 dark:text-rose-300 dark:bg-rose-950/40',
    },
    {
        label: 'Open Risk',
        helper: 'All active plans',
        percent: formatPercent(props.profile.max_open_risk_percent),
        nominal: calculateNominal(props.profile.max_open_risk_percent),
        icon: Layers3,
        tone: 'text-sky-600 bg-sky-50 dark:text-sky-300 dark:bg-sky-950/40',
    },
]);
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article
            v-for="card in cards"
            :key="card.label"
            class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 dark:text-slate-500">
                        {{ card.label }}
                    </p>
                    <p class="mt-1 truncate text-xs font-semibold text-slate-500 dark:text-slate-400">
                        {{ card.helper }}
                    </p>
                </div>
                <div :class="['flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl', card.tone]">
                    <component :is="card.icon" class="h-5 w-5" :stroke-width="2.5" />
                </div>
            </div>

            <div class="mt-5 flex items-end justify-between gap-4">
                <div>
                    <p class="text-2xl font-black tracking-tight text-slate-900 dark:text-white">
                        {{ card.percent }}
                    </p>
                    <p class="mt-1 text-sm font-bold text-slate-500 dark:text-slate-400">
                        {{ card.nominal }}
                    </p>
                </div>
            </div>
        </article>
    </div>
</template>
