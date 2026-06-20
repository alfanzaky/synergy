<script setup>
import { computed } from 'vue';
import { Target, TrendingUp, TrendingDown, HelpCircle, AlertCircle, ShieldAlert } from 'lucide-vue-next';
import TradePlanQualityScore from './TradePlanQualityScore.vue';

const props = defineProps({
    bias: { type: String, required: true },
    entryPrice: { type: [Number, String], required: true },
    stopLoss: { type: [Number, String], required: true },
    takeProfit: { type: [Number, String], required: true },
    riskPercent: { type: [Number, String], required: true },
    notes: { type: String, default: '' },
    invalidationReason: { type: String, default: '' },
    setupType: { type: String, default: '' },
    timeframe: { type: String, default: '' },
    portfolioBalance: { type: [Number, String], default: 0 },
});

const entry = computed(() => Number.parseFloat(props.entryPrice) || 0);
const sl = computed(() => Number.parseFloat(props.stopLoss) || 0);
const tp = computed(() => Number.parseFloat(props.takeProfit) || 0);
const risk = computed(() => Number.parseFloat(props.riskPercent) || 0);
const balance = computed(() => Number.parseFloat(props.portfolioBalance) || 0);

const hasLevels = computed(() => entry.value > 0 && sl.value > 0 && tp.value > 0);
const slDistance = computed(() => hasLevels.value ? Math.abs(entry.value - sl.value) : 0);
const tpDistance = computed(() => hasLevels.value ? Math.abs(tp.value - entry.value) : 0);

const rrRatio = computed(() => {
    if (!hasLevels.value || slDistance.value === 0) return null;
    return Number((tpDistance.value / slDistance.value).toFixed(2));
});

const estimatedRiskAmount = computed(() => {
    if (balance.value <= 0 || risk.value <= 0) return null;
    return ((balance.value * risk.value) / 100).toFixed(2);
});

const qualityScore = computed(() => {
    let score = 0;

    if (rrRatio.value !== null && rrRatio.value >= 2.0) score += 25;
    if (risk.value > 0 && risk.value <= 2.0) score += 15;
    if (props.notes.trim() !== '') score += 10;
    if (props.invalidationReason.trim() !== '') score += 10;
    if (props.setupType.trim() !== '') score += 10;
    if (props.timeframe.trim() !== '') score += 5;
    if (props.bias !== 'neutral') score += 5;

    return Math.min(score, 100);
});

const directionError = computed(() => {
    if (!hasLevels.value || !props.bias || props.bias === 'neutral') return null;

    if (props.bias === 'bullish') {
        if (sl.value >= entry.value) return 'Bullish plan invalid: stop loss must be below entry.';
        if (tp.value <= entry.value) return 'Bullish plan invalid: take profit must be above entry.';
    }

    if (props.bias === 'bearish') {
        if (sl.value <= entry.value) return 'Bearish plan invalid: stop loss must be above entry.';
        if (tp.value >= entry.value) return 'Bearish plan invalid: take profit must be below entry.';
    }

    return null;
});

const warnings = computed(() => {
    const list = [];

    if (!props.setupType.trim()) list.push('Choose a setup type so this plan has structure.');
    if (!props.timeframe.trim()) list.push('Set a timeframe for this setup.');

    if (risk.value > 2.0) {
        list.push('Risk is above 2%. Reduce it unless this is intentional.');
    }

    if (rrRatio.value !== null) {
        if (rrRatio.value < 1.5) {
            list.push('R:R is below 1.5. This setup is weak unless context is exceptional.');
        } else if (rrRatio.value < 2.0) {
            list.push('R:R is below 2.0. Trade quality score will stay limited.');
        }
    }

    if (!props.notes.trim()) list.push('Add setup notes so the reason is not just vibes with candlesticks.');
    if (!props.invalidationReason.trim()) list.push('Add invalidation criteria before this becomes planned.');

    return list;
});

const biasConfig = computed(() => {
    switch (props.bias) {
        case 'bullish':
            return { text: 'Bullish', class: 'text-emerald-700 bg-emerald-50 border-emerald-200 dark:text-emerald-300 dark:bg-emerald-500/10 dark:border-emerald-500/20', icon: TrendingUp };
        case 'bearish':
            return { text: 'Bearish', class: 'text-rose-700 bg-rose-50 border-rose-200 dark:text-rose-300 dark:bg-rose-500/10 dark:border-rose-500/20', icon: TrendingDown };
        default:
            return { text: 'Neutral', class: 'text-slate-600 bg-slate-100 border-slate-200 dark:text-slate-300 dark:bg-slate-800/70 dark:border-slate-700', icon: HelpCircle };
    }
});

const rrClass = computed(() => {
    if (rrRatio.value === null) return 'text-slate-400 dark:text-slate-500';
    if (rrRatio.value >= 2) return 'text-slate-950 dark:text-white';
    if (rrRatio.value >= 1.5) return 'text-slate-800 dark:text-slate-100';
    return 'text-rose-700 dark:text-rose-300';
});

const rrToneClass = computed(() => {
    if (rrRatio.value === null) return 'border-slate-200 dark:border-slate-800';
    if (rrRatio.value >= 2) return 'border-slate-300 dark:border-slate-700';
    if (rrRatio.value >= 1.5) return 'border-amber-200 dark:border-amber-500/20';
    return 'border-rose-200 dark:border-rose-500/20';
});

const formatDistance = (value) => value > 0 ? value.toFixed(5).replace(/0+$/, '').replace(/\.$/, '') : '-';
</script>

<template>
    <div class="sticky top-24 space-y-6">
        <div class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h4 class="mb-6 flex items-center justify-between text-xs font-bold uppercase tracking-widest text-slate-500 dark:text-slate-400">
                <span>Live Plan Preview</span>
                <span class="inline-flex items-center gap-1 rounded-lg border px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider" :class="biasConfig.class">
                    <component :is="biasConfig.icon" class="h-3 w-3" />
                    {{ biasConfig.text }}
                </span>
            </h4>

            <div class="space-y-4">
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-gray-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                    <span class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Quality Score</span>
                    <TradePlanQualityScore :score="qualityScore" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="rounded-2xl border bg-gray-50 p-4 dark:bg-slate-950/40" :class="rrToneClass">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-slate-500">R:R Ratio</span>
                        <div class="mt-1 text-2xl font-extrabold" :class="rrClass">
                            {{ rrRatio !== null ? rrRatio + 'x' : '-' }}
                        </div>
                    </div>

                    <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Risk Target</span>
                        <div class="mt-1 text-2xl font-extrabold text-slate-950 dark:text-white">
                            {{ risk > 0 ? risk + '%' : '-' }}
                        </div>
                        <div v-if="estimatedRiskAmount" class="mt-1 text-[10px] font-medium text-slate-500 dark:text-slate-400">
                            ≈ {{ estimatedRiskAmount }} account currency
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                        <span class="text-[9px] font-bold uppercase tracking-widest text-slate-500">SL Distance</span>
                        <div class="mt-1 font-mono text-sm font-bold text-slate-800 dark:text-slate-100">
                            {{ formatDistance(slDistance) }}
                        </div>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                        <span class="text-[9px] font-bold uppercase tracking-widest text-slate-500">TP Distance</span>
                        <div class="mt-1 font-mono text-sm font-bold text-slate-800 dark:text-slate-100">
                            {{ formatDistance(tpDistance) }}
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                        <span class="text-[9px] font-bold uppercase tracking-widest text-slate-500">Timeframe</span>
                        <div class="mt-1 text-sm font-bold text-slate-900 dark:text-white">{{ timeframe || '-' }}</div>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4 dark:border-slate-800 dark:bg-slate-950/40">
                        <span class="text-[9px] font-bold uppercase tracking-widest text-slate-500">Setup</span>
                        <div class="mt-1 truncate text-sm font-bold text-slate-900 dark:text-white">{{ setupType || '-' }}</div>
                    </div>
                </div>
            </div>

            <div class="mt-6 space-y-3">
                <div v-if="directionError" class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                    <ShieldAlert class="mt-0.5 h-4 w-4 flex-shrink-0" />
                    <div>
                        <span class="font-bold">Invalid Direction</span>
                        <p class="mt-1 leading-relaxed text-rose-700/80 dark:text-rose-200/80">{{ directionError }}</p>
                    </div>
                </div>

                <div v-else-if="warnings.length > 0" class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                    <AlertCircle class="mt-0.5 h-4 w-4 flex-shrink-0" />
                    <div class="w-full space-y-1">
                        <span class="block font-bold">Setup Suggestions</span>
                        <ul class="list-inside list-disc space-y-1 text-amber-800/80 dark:text-amber-200/80">
                            <li v-for="(warning, index) in warnings" :key="index">{{ warning }}</li>
                        </ul>
                    </div>
                </div>

                <div v-else-if="hasLevels" class="flex items-start gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200">
                    <Target class="mt-0.5 h-4 w-4 flex-shrink-0" />
                    <div>
                        <span class="font-bold">Looks Good</span>
                        <p class="mt-1 leading-relaxed text-slate-600 dark:text-slate-400">Setup parameters are valid and documented.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
