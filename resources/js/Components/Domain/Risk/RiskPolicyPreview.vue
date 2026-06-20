<script setup>
import { computed } from 'vue';
import { CheckCircle2, Clock3, Crosshair, ListChecks, ShieldCheck, Target, TrendingDown } from 'lucide-vue-next';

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
        return '';
    }

    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: props.portfolio?.currency || 'USD',
        maximumFractionDigits: 2,
    }).format(number);
};

const amountSuffix = (percentage) => {
    const balance = numberValue(props.portfolio?.balance);
    const percent = numberValue(percentage);

    if (balance === null || percent === null) {
        return '';
    }

    return ` / ${formatMoney((percent / 100) * balance)}`;
};

const minRr = computed(() => {
    const value = numberValue(props.profile.min_risk_reward_ratio);
    return value === null ? '-' : value.toFixed(1);
});

const policyItems = computed(() => [
    {
        icon: Target,
        label: 'Per trade cap',
        text: `${formatPercent(props.profile.risk_per_trade_percent)}${amountSuffix(props.profile.risk_per_trade_percent)}`,
        tone: 'bg-indigo-50 text-indigo-600 dark:bg-indigo-950/40 dark:text-indigo-300',
    },
    {
        icon: TrendingDown,
        label: 'Daily guardrail',
        text: `${formatPercent(props.profile.max_daily_loss_percent)}${amountSuffix(props.profile.max_daily_loss_percent)}`,
        tone: 'bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-300',
    },
    {
        icon: Crosshair,
        label: 'Minimum quality',
        text: `${minRr.value}R minimum reward/risk`,
        tone: 'bg-sky-50 text-sky-600 dark:bg-sky-950/40 dark:text-sky-300',
    },
    {
        icon: CheckCircle2,
        label: 'Stop rule',
        text: props.profile.require_stop_loss ? 'Required in planned trades' : 'Manual review required',
        tone: props.profile.require_stop_loss
            ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-300'
            : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300',
    },
    {
        icon: Clock3,
        label: 'Cooldown',
        text: `After ${props.profile.cooldown_after_losses ?? '-'} red results`,
        tone: 'bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-300',
    },
    {
        icon: ListChecks,
        label: 'Trade count',
        text: `Max ${props.profile.max_trades_per_day ?? '-'} trades per day`,
        tone: 'bg-purple-50 text-purple-600 dark:bg-purple-950/40 dark:text-purple-300',
    },
]);
</script>

<template>
    <section class="rounded-3xl border border-slate-100 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 dark:text-slate-500">
                    Policy Preview
                </p>
                <h2 class="mt-2 text-lg font-black text-slate-900 dark:text-white">
                    How the profile reads
                </h2>
            </div>
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/40 dark:text-indigo-300">
                <ShieldCheck class="h-5 w-5" :stroke-width="2.5" />
            </div>
        </div>

        <ul class="mt-6 space-y-3">
            <li
                v-for="item in policyItems"
                :key="item.label"
                class="flex items-start gap-3 rounded-2xl border border-slate-100 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-950/40"
            >
                <div :class="['flex h-9 w-9 shrink-0 items-center justify-center rounded-xl', item.tone]">
                    <component :is="item.icon" class="h-4 w-4" :stroke-width="2.5" />
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 dark:text-slate-500">
                        {{ item.label }}
                    </p>
                    <p class="mt-1 text-sm font-bold leading-5 text-slate-800 dark:text-slate-200">
                        {{ item.text }}
                    </p>
                </div>
            </li>
        </ul>
    </section>
</template>
