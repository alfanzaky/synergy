<script setup>
import { computed } from 'vue';
import { AlertTriangle, BarChart3, Clock3, Target, TrendingDown, TrendingUp } from 'lucide-vue-next';
import { useFormatter } from '@/Composables/useFormatter';

const props = defineProps({
    data: {
        type: Object,
        default: () => ({}),
    },
});

const { formatCurrency } = useFormatter();

const metrics = computed(() => props.data || {});
const hourLabels = computed(() => metrics.value?.hourOfDay?.labels || []);
const hourTrades = computed(() => metrics.value?.hourOfDay?.trades || []);
const hourAvgPnl = computed(() => metrics.value?.hourOfDay?.avgPnl || []);
const dayLabels = computed(() => metrics.value?.dayOfWeek?.labels || []);
const dayTrades = computed(() => metrics.value?.dayOfWeek?.trades || []);
const dayPnl = computed(() => metrics.value?.dayOfWeek?.pnl || []);

const totalTrades = computed(() => hourTrades.value.reduce((sum, value) => sum + Number(value || 0), 0));
const activeHours = computed(() => hourTrades.value.filter((value) => Number(value || 0) > 0).length);
const minHourSample = computed(() => Math.max(2, Math.ceil(totalTrades.value * 0.06)));
const minDaySample = computed(() => Math.max(2, Math.ceil(totalTrades.value * 0.10)));

const quality = computed(() => {
    if (totalTrades.value >= 50) {
        return {
            label: 'Strong sample',
            tone: 'text-emerald-600 bg-emerald-500/10 border-emerald-500/20',
            message: 'Patterns are more useful because enough closed trades are included.',
        };
    }

    if (totalTrades.value >= 15) {
        return {
            label: 'Early pattern',
            tone: 'text-amber-600 bg-amber-500/10 border-amber-500/20',
            message: 'Useful as a hint, but one large trade can still distort the chart.',
        };
    }

    return {
        label: 'Low sample',
        tone: 'text-rose-600 bg-rose-500/10 border-rose-500/20',
        message: 'Treat this page as directional only until more closed trades are synced.',
    };
});

const eligibleHours = computed(() => hourLabels.value
    .map((label, index) => ({
        label,
        trades: Number(hourTrades.value[index] || 0),
        avgPnl: Number(hourAvgPnl.value[index] || 0),
    }))
    .filter((item) => item.trades >= minHourSample.value));

const bestHour = computed(() => [...eligibleHours.value].sort((a, b) => b.avgPnl - a.avgPnl)[0] || null);
const weakestHour = computed(() => [...eligibleHours.value].sort((a, b) => a.avgPnl - b.avgPnl)[0] || null);
const mostActiveHour = computed(() => hourLabels.value
    .map((label, index) => ({ label, trades: Number(hourTrades.value[index] || 0) }))
    .sort((a, b) => b.trades - a.trades)[0] || null);

const eligibleDays = computed(() => dayLabels.value
    .map((label, index) => ({
        label,
        trades: Number(dayTrades.value[index] || 0),
        pnl: Number(dayPnl.value[index] || 0),
    }))
    .filter((item) => item.trades >= minDaySample.value));

const bestDay = computed(() => [...eligibleDays.value].sort((a, b) => b.pnl - a.pnl)[0] || null);
const weakestDay = computed(() => [...eligibleDays.value].sort((a, b) => a.pnl - b.pnl)[0] || null);

const cards = computed(() => [
    {
        label: 'Closed trades analyzed',
        value: totalTrades.value,
        detail: `${activeHours.value} active entry hours`,
        icon: BarChart3,
    },
    {
        label: 'Best entry hour',
        value: bestHour.value?.label || 'Need more data',
        detail: bestHour.value ? `${formatCurrency(bestHour.value.avgPnl)} avg / ${bestHour.value.trades} trades` : `Needs ${minHourSample.value}+ trades/hour`,
        icon: TrendingUp,
    },
    {
        label: 'Weakest entry hour',
        value: weakestHour.value?.label || 'Need more data',
        detail: weakestHour.value ? `${formatCurrency(weakestHour.value.avgPnl)} avg / ${weakestHour.value.trades} trades` : `Needs ${minHourSample.value}+ trades/hour`,
        icon: TrendingDown,
    },
    {
        label: 'Most active hour',
        value: mostActiveHour.value?.trades > 0 ? mostActiveHour.value.label : 'No trades',
        detail: mostActiveHour.value?.trades > 0 ? `${mostActiveHour.value.trades} trades opened` : 'No closed trade sample yet',
        icon: Clock3,
    },
    {
        label: 'Best weekday',
        value: bestDay.value?.label || 'Need more data',
        detail: bestDay.value ? `${formatCurrency(bestDay.value.pnl)} total / ${bestDay.value.trades} trades` : `Needs ${minDaySample.value}+ trades/day`,
        icon: Target,
    },
]);
</script>

<template>
    <section class="rounded-[32px] border border-slate-200/70 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/90 lg:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-[10px] font-black uppercase tracking-[0.24em] text-slate-400 dark:text-slate-500">Time Metrics Digest</p>
                    <span :class="['rounded-full border px-2.5 py-1 text-[10px] font-black uppercase tracking-[0.18em]', quality.tone]">
                        {{ quality.label }}
                    </span>
                </div>
                <h3 class="mt-2 text-lg font-black tracking-tight text-slate-950 dark:text-white">When your trading time helps or hurts you</h3>
                <p class="mt-1 max-w-3xl text-xs font-semibold leading-6 text-slate-500 dark:text-slate-400">
                    This section uses closed trades in the selected dashboard range. Entry hour and weekday are grouped in broker/server time, then the page highlights only buckets with enough samples to reduce fake confidence.
                </p>
            </div>

            <div class="flex max-w-md gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-3 text-xs font-semibold leading-5 text-slate-600 dark:border-slate-800 dark:bg-slate-950/40 dark:text-slate-400">
                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
                <span>{{ quality.message }}</span>
            </div>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <div
                v-for="card in cards"
                :key="card.label"
                class="rounded-3xl border border-slate-200/70 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/30"
            >
                <component :is="card.icon" class="h-4 w-4 text-indigo-500" />
                <p class="mt-3 text-[10px] font-black uppercase tracking-[0.20em] text-slate-400 dark:text-slate-500">{{ card.label }}</p>
                <p class="mt-1 text-base font-black text-slate-950 dark:text-white">{{ card.value }}</p>
                <p class="mt-1 text-xs font-semibold text-slate-500 dark:text-slate-400">{{ card.detail }}</p>
            </div>
        </div>

        <div v-if="weakestDay" class="mt-4 rounded-2xl border border-rose-500/20 bg-rose-500/5 px-4 py-3 text-xs font-semibold leading-5 text-rose-700 dark:text-rose-300">
            Weakest weekday in this sample: <span class="font-black">{{ weakestDay.label }}</span> with {{ formatCurrency(weakestDay.pnl) }} across {{ weakestDay.trades }} trades. Review screenshots and journal notes before turning this into a rule.
        </div>
    </section>
</template>
