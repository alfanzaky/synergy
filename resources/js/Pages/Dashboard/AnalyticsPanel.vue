<script setup>
import { computed } from 'vue';
import { Deferred, Link } from '@inertiajs/vue3';
import StatCard from '@/Components/Common/StatCard.vue';
import EmptyState from '@/Components/Common/EmptyState.vue';
import DeferredFallback from '@/Components/Shared/DeferredFallback.vue';
import { useFormatter } from '@/Composables/useFormatter';

const props = defineProps({
    analyticsData: {
        type: Object,
        default: () => ({}),
    },
    currency: {
        type: String,
        default: 'USD',
    },
});

const { formatCurrency, formatNumber, formatChangePercent } = useFormatter();

const totalTrades = computed(() => Number(props.analyticsData?.total_trades || 0));
const hasAnalyticsData = computed(() => totalTrades.value > 0);
const averageTradeTimeSeconds = computed(() => Number(props.analyticsData?.average_trade_time || 0));

const realizedPnlClass = computed(() => (
    Number(props.analyticsData?.realized_pnl || 0) >= 0
        ? 'text-emerald-600 dark:text-emerald-400'
        : 'text-rose-600 dark:text-rose-400'
));

const expectedValueClass = computed(() => (
    Number(props.analyticsData?.expected_value || 0) >= 0
        ? 'text-emerald-600 dark:text-emerald-400'
        : 'text-rose-600 dark:text-rose-400'
));

const profitFactorClass = computed(() => (
    Number(props.analyticsData?.profit_factor || 0) >= 1
        ? 'text-emerald-600 dark:text-emerald-400'
        : 'text-rose-600 dark:text-rose-400'
));
</script>

<template>
    <div class="mt-8 space-y-6">
        <Deferred data="analytics">
            <template #fallback>
                <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                    <div class="rounded-3xl border border-gray-200/60 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 lg:p-8 xl:col-span-2">
                        <div class="mb-6 h-4 w-40 rounded-full bg-gray-100 dark:bg-slate-800"></div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <DeferredFallback type="grid" :count="4" />
                        </div>
                    </div>

                    <div class="rounded-3xl border border-gray-200/60 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 lg:p-8">
                        <div class="mb-6 h-4 w-36 rounded-full bg-gray-100 dark:bg-slate-800"></div>

                        <DeferredFallback type="list" :count="4" />
                    </div>
                </div>
            </template>

            <template v-if="hasAnalyticsData">
                <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                    <div class="rounded-3xl border border-gray-200/60 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 lg:p-8 xl:col-span-2">
                        <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <h2 class="text-xl font-bold tracking-tight text-gray-900 dark:text-white">
                                    Analytics Snapshot
                                </h2>

                                <p class="mt-2 max-w-2xl text-sm leading-7 text-slate-500 dark:text-slate-400">
                                    A clean read on your realized performance, expectancy, and edge quality from completed trades.
                                </p>
                            </div>

                            <span class="inline-flex h-10 items-center rounded-2xl border border-emerald-100 bg-emerald-50 px-4 text-[11px] font-black uppercase tracking-[0.24em] text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                                {{ formatNumber(totalTrades, 0) }} closed trades
                            </span>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <StatCard
                                title="Realized PNL"
                                :value="formatCurrency(analyticsData?.realized_pnl || 0, currency)"
                                :valueClass="realizedPnlClass"
                            />

                            <StatCard
                                title="Expected Value"
                                :value="formatCurrency(analyticsData?.expected_value || 0, currency)"
                                :valueClass="expectedValueClass"
                            />

                            <StatCard
                                title="Profit Factor"
                                :value="formatNumber(analyticsData?.profit_factor || 0, 2)"
                                :valueClass="profitFactorClass"
                            />

                            <StatCard
                                title="Average RR"
                                :value="formatNumber(analyticsData?.average_rr || 0, 2)"
                            />
                        </div>
                    </div>

                    <div class="rounded-3xl border border-gray-200/60 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 lg:p-8">
                        <h3 class="text-lg font-bold tracking-tight text-gray-900 dark:text-white">
                            Quick Read
                        </h3>

                        <div class="mt-6 space-y-3">
                            <div class="flex items-center justify-between rounded-2xl border border-gray-100 bg-gray-50/70 px-4 py-4 dark:border-slate-800 dark:bg-slate-950/50">
                                <span class="text-[11px] font-black uppercase tracking-[0.24em] text-slate-400 dark:text-slate-500">
                                    Win Rate
                                </span>

                                <span class="text-base font-bold text-gray-900 dark:text-white">
                                    {{ formatChangePercent(analyticsData?.win_rate || 0) }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between rounded-2xl border border-emerald-100/60 bg-emerald-50/40 px-4 py-4 dark:border-emerald-800/50 dark:bg-emerald-900/10">
                                <span class="text-[11px] font-black uppercase tracking-[0.24em] text-emerald-700/70 dark:text-emerald-300/70">
                                    Winning Trades
                                </span>

                                <span class="text-base font-bold text-emerald-600 dark:text-emerald-400">
                                    {{ formatNumber(analyticsData?.winning_trades || 0, 0) }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between rounded-2xl border border-rose-100/60 bg-rose-50/40 px-4 py-4 dark:border-rose-800/50 dark:bg-rose-900/10">
                                <span class="text-[11px] font-black uppercase tracking-[0.24em] text-rose-700/70 dark:text-rose-300/70">
                                    Losing Trades
                                </span>

                                <span class="text-base font-bold text-rose-600 dark:text-rose-400">
                                    {{ formatNumber(analyticsData?.losing_trades || 0, 0) }}
                                </span>
                            </div>

                            <div class="rounded-2xl border border-gray-100 bg-white/80 px-4 py-4 dark:border-slate-800 dark:bg-slate-950/50">
                                <p class="text-[11px] font-black uppercase tracking-[0.24em] text-slate-400 dark:text-slate-500">
                                    Average Trade Time
                                </p>

                                <p class="mt-3 text-lg font-bold tracking-tight text-gray-900 dark:text-white">
                                    <template v-if="averageTradeTimeSeconds >= 3600">
                                        {{ Math.floor(averageTradeTimeSeconds / 3600) }}h
                                    </template>

                                    {{ Math.floor((averageTradeTimeSeconds % 3600) / 60) }}m

                                    <template v-if="averageTradeTimeSeconds < 60">
                                        {{ Math.floor(averageTradeTimeSeconds % 60) }}s
                                    </template>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-gray-200/60 bg-white px-6 py-5 dark:border-slate-800 dark:bg-slate-900 lg:px-8 lg:py-6">
                    <p class="text-sm leading-7 text-slate-500 dark:text-slate-400">
                        Need timing and seasonality context? The <span class="font-semibold text-slate-700 dark:text-slate-200">Time Metrics</span> and <span class="font-semibold text-slate-700 dark:text-slate-200">Calendar</span> tabs break down when your edge tends to show up.
                    </p>
                </div>
            </template>

            <div v-else class="rounded-3xl border border-gray-200/60 bg-white px-6 py-8 dark:border-slate-800 dark:bg-slate-900 lg:px-10 lg:py-12">
                <EmptyState
                    title="Analytics unlock after your first closed trade"
                    message="Win rate, realized PNL, and expectancy are calculated from completed trades. Add a manual trade or sync a broker portfolio to start building this view."
                    :show-action="true"
                >
                    <template #action>
                        <Link
                            :href="route('trades.create')"
                            class="inline-flex h-12 items-center justify-center rounded-2xl bg-indigo-600 px-6 text-[11px] font-black uppercase tracking-[0.28em] text-white transition hover:bg-indigo-500 active:scale-[0.98]"
                        >
                            Add Your First Trade
                        </Link>
                    </template>
                </EmptyState>
            </div>
        </Deferred>
    </div>
</template>