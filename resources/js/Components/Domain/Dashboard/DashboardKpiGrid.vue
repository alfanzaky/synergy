<script setup>
import { computed } from 'vue';
import { Deferred } from '@inertiajs/vue3';
import StatCard from '@/Components/Common/StatCard.vue';
import { useMt5 } from '@/Composables/useMt5';
import { useFormatter } from '@/Composables/useFormatter';

const props = defineProps({
    activePortfolio: {
        type: Object,
        default: () => ({}),
    },
    summaryData: {
        type: Object,
        default: () => ({}),
    },
    analyticsData: {
        type: Object,
        default: () => ({}),
    },
    currency: {
        type: String,
        default: 'USD',
    },
});

const { isConnected, floatingPnl, liveBalance, liveCredit } = useMt5();
const { formatCurrency, formatNumber, formatChangePercent } = useFormatter();

const averageTradeTimeSeconds = computed(() => Number(props.analyticsData?.average_trade_time || 0));

const realizedPnlClass = computed(() => (
    Number(props.analyticsData?.realized_pnl || 0) >= 0
        ? 'text-emerald-600 dark:text-emerald-400'
        : 'text-rose-600 dark:text-rose-400'
));

const profitFactorClass = computed(() => (
    Number(props.analyticsData?.profit_factor || 0) >= 1
        ? 'text-emerald-600 dark:text-emerald-400'
        : 'text-rose-600 dark:text-rose-400'
));

const expectedValueClass = computed(() => (
    Number(props.analyticsData?.expected_value || 0) >= 0
        ? 'text-emerald-600 dark:text-emerald-400'
        : 'text-rose-600 dark:text-rose-400'
));

const balance = computed(() => (
    liveBalance.value !== null
        ? liveBalance.value
        : props.activePortfolio?.balance || props.summaryData?.balance || 0
));

const credit = computed(() => (
    liveCredit.value !== null
        ? liveCredit.value
        : props.activePortfolio?.credit || 0
));

const floatingPnlValue = computed(() => (
    isConnected.value
        ? floatingPnl.value
        : props.summaryData?.floating_pnl || 0
));

const floatingPnlClass = computed(() => (
    Number(floatingPnlValue.value) >= 0
        ? 'text-emerald-600 dark:text-emerald-400'
        : 'text-rose-600 dark:text-rose-400'
));

const balanceSubValueClass = computed(() => (
    isConnected.value
        ? 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 font-medium'
        : 'bg-gray-100 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 font-medium'
));

const floatingPnlSubValueClass = computed(() => (
    isConnected.value
        ? 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 font-medium'
        : 'bg-gray-100 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 font-medium'
));
</script>

<template>
    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
        <!-- Row 1: Realized PNL / Win Rate / Avg RR -->
        <Deferred data="analytics">
            <template #fallback>
                <div
                    v-for="n in 3"
                    :key="`analytics-row-1-${n}`"
                    class="h-[88px] animate-pulse rounded-2xl bg-gray-100 dark:bg-slate-800"
                />
            </template>

            <StatCard
                title="Realized PNL"
                :value="formatCurrency(analyticsData?.realized_pnl || 0, currency)"
                :valueClass="realizedPnlClass"
                sub-value="Closed trades"
                sub-value-class="bg-gray-100 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 font-medium"
            />

            <div class="rounded-2xl border border-gray-200/60 bg-white p-5 transition-all duration-300 hover:border-indigo-100 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500/30">
                <p class="mb-3 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">
                    Win Rate
                </p>

                <div class="flex items-end justify-between">
                    <span class="text-lg font-bold tracking-tight text-gray-900 dark:text-white lg:text-xl">
                        {{ formatChangePercent(analyticsData?.win_rate || 0) }}
                    </span>

                    <div class="flex gap-1">
                        <span class="rounded-lg border border-emerald-100/50 bg-emerald-50 px-2 py-1 text-[9px] font-bold text-emerald-600 dark:border-emerald-800/50 dark:bg-emerald-900/30 dark:text-emerald-400">
                            {{ analyticsData?.winning_trades || 0 }}W
                        </span>

                        <span class="rounded-lg border border-rose-100/50 bg-rose-50 px-2 py-1 text-[9px] font-bold text-rose-600 dark:border-rose-800/50 dark:bg-rose-900/30 dark:text-rose-400">
                            {{ analyticsData?.losing_trades || 0 }}L
                        </span>
                    </div>
                </div>
            </div>

            <StatCard
                title="Avg RR"
                :value="formatNumber(analyticsData?.average_rr || 0, 2)"
            />
        </Deferred>

        <!-- Row 2: Profit Factor / Expected Value / Avg Trade Time -->
        <Deferred data="analytics">
            <template #fallback>
                <div
                    v-for="n in 3"
                    :key="`analytics-row-2-${n}`"
                    class="h-[88px] animate-pulse rounded-2xl bg-gray-100 dark:bg-slate-800"
                />
            </template>

            <StatCard
                title="Profit Factor"
                :value="formatNumber(analyticsData?.profit_factor || 0, 2)"
                :valueClass="profitFactorClass"
            />

            <StatCard
                title="Expected Value"
                :value="formatCurrency(analyticsData?.expected_value || 0, currency)"
                :valueClass="expectedValueClass"
            />

            <div class="rounded-2xl border border-gray-200/60 bg-white p-5 transition-all duration-300 hover:border-indigo-100 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500/30">
                <p class="mb-3 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">
                    Avg Trade Time
                </p>

                <div class="flex items-baseline gap-1 text-lg font-bold tracking-tight text-gray-900 dark:text-white lg:text-xl">
                    <template v-if="averageTradeTimeSeconds >= 3600">
                        <span>{{ Math.floor(averageTradeTimeSeconds / 3600) }}</span>
                        <span class="text-[10px] font-bold uppercase text-slate-400 dark:text-slate-500">h</span>
                    </template>

                    <span>{{ Math.floor((averageTradeTimeSeconds % 3600) / 60) }}</span>
                    <span class="text-[10px] font-bold uppercase text-slate-400 dark:text-slate-500">m</span>

                    <template v-if="averageTradeTimeSeconds > 0 && averageTradeTimeSeconds < 60">
                        <span>{{ Math.floor(averageTradeTimeSeconds % 60) }}</span>
                        <span class="text-[10px] font-bold uppercase text-slate-400 dark:text-slate-500">s</span>
                    </template>

                    <span
                        v-if="averageTradeTimeSeconds === 0"
                        class="text-lg font-bold text-slate-300 dark:text-slate-600"
                    >
                        —
                    </span>
                </div>
            </div>
        </Deferred>

        <!-- Row 3: Balance / Floating PNL / Total Fees -->
        <StatCard
            title="Balance"
            :value="formatCurrency(balance, currency)"
            :subValue="isConnected ? 'Live' : 'Settled'"
            :subValueClass="balanceSubValueClass"
            :extraContent="credit > 0"
        >
            <template #extra>
                <div class="mt-1 flex items-center justify-between border-t border-gray-100 pt-2 dark:border-slate-800/50">
                    <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400">
                        Credit
                    </span>

                    <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400">
                        {{ formatCurrency(credit, currency) }}
                    </span>
                </div>
            </template>
        </StatCard>

        <StatCard
            title="Floating PNL"
            :value="formatCurrency(floatingPnlValue, currency)"
            :valueClass="floatingPnlClass"
            :subValue="isConnected ? 'Live P/L' : 'Last P/L'"
            :subValueClass="floatingPnlSubValueClass"
        />

        <Deferred data="analytics">
            <template #fallback>
                <div class="h-[88px] animate-pulse rounded-2xl bg-gray-100 dark:bg-slate-800" />
            </template>

            <StatCard
                title="Total Fees"
                :value="formatCurrency(analyticsData?.total_fees || 0, currency)"
            />
        </Deferred>
    </div>
</template>