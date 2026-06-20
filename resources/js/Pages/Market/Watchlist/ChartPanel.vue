<script setup>
import { computed, ref } from 'vue';
import {
    TrendingUp,
    TrendingDown,
    Bell,
    LineChart,
    CircleDollarSign,
} from 'lucide-vue-next';

const props = defineProps({
    selectedSymbol: {
        type: [String, null],
        required: true
    },
    priceSymbol: {
        type: [String, null],
        default: null,
    },
    fallbackSymbol: {
        type: [String, null],
        default: null,
    },
    selectedSymbolType: {
        type: [String, null],
        required: false
    },
    currentInterval: {
        type: String,
        default: '60',
    },
    chartIntervals: {
        type: Array,
        default: () => [],
    },
    changeChartInterval: {
        type: Function,
        default: null,
    },
    isPriceLoading: {
        type: Boolean,
        required: true
    },
    getLivePrice: {
        type: Function,
        required: true
    },
    getSymbolCategory: {
        type: Function,
        required: true
    },
    formatPrice: {
        type: Function,
        required: true
    },
    formatChangePercent: {
        type: Function,
        required: true
    }
});

const tvChartContainer = ref(null);

const livePrice = computed(() => props.getLivePrice(
    props.priceSymbol || props.selectedSymbol,
    props.fallbackSymbol || props.selectedSymbol
));
const priceFormatSymbol = computed(() => props.priceSymbol || props.selectedSymbol);

const availableIntervals = computed(() => props.chartIntervals || []);

const handleIntervalChange = (interval) => {
    if (!interval || typeof props.changeChartInterval !== 'function') return;

    props.changeChartInterval(interval);
};

const quoteSourceBadgeText = computed(() => {
    if (livePrice.value.source === 'mt5') return 'MT5 Live';
    if (livePrice.value.source === 'external') return 'External';
    if (livePrice.value.source === 'api') return 'API';
    if (livePrice.value.source === 'stale' || livePrice.value.isStale) return 'Stale';

    return 'Feed';
});

const quoteSourceCaption = computed(() => {
    if (livePrice.value.source === 'mt5') return 'Broker live quote';
    if (livePrice.value.source === 'external') return 'Indicative external quote';
    if (livePrice.value.source === 'api') return 'Public market feed';
    if (livePrice.value.source === 'stale' || livePrice.value.isStale) return 'Last known quote';

    return livePrice.value.sourceLabel || 'Market quote';
});

const quoteSourceBadgeClass = computed(() => {
    if (livePrice.value.source === 'mt5') {
        return 'text-indigo-500 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 border-indigo-100 dark:border-indigo-800/50 animate-pulse';
    }

    if (livePrice.value.source === 'external') {
        return 'text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-900/20 border-amber-100 dark:border-amber-800/50';
    }

    if (livePrice.value.source === 'stale' || livePrice.value.isStale) {
        return 'text-slate-500 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700';
    }

    return 'text-gray-500 dark:text-slate-400 bg-gray-50 dark:bg-slate-900 border-gray-100 dark:border-slate-800';
});

const quoteSourceTitle = computed(() => {
    const label = livePrice.value.sourceLabel || quoteSourceCaption.value;
    const matchedSymbol = livePrice.value.data?.matchedSymbol ? ` • ${livePrice.value.data.matchedSymbol}` : '';
    const quotedAt = livePrice.value.data?.quotedAt ? ` • ${livePrice.value.data.quotedAt}` : '';

    return `${label}${matchedSymbol}${quotedAt}`;
});

defineExpose({
    tvChartContainer
});
</script>

<template>
    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- PANEL KANAN — TV Advanced Chart                             -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <div class="flex-1 flex flex-col overflow-hidden relative bg-white dark:bg-slate-950">
        <!-- Chart Info Bar (Sub Bar) - Compact Layout -->
        <div v-if="selectedSymbol" class="flex items-center gap-4 sm:gap-6 px-6 py-3 border-b border-gray-100 dark:border-slate-800 bg-white/80 dark:bg-slate-950/80 backdrop-blur-sm z-10 flex-shrink-0">
            <!-- Symbol & Category -->
            <div class="flex items-center gap-3">
                <div
                    :class="getSymbolCategory(selectedSymbol, selectedSymbolType).color"
                    class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center shadow-sm dark:shadow-none"
                >
                    <CircleDollarSign class="w-4 h-4 sm:w-5 sm:h-5 opacity-80" :stroke-width="2" />
                </div>
                <div class="flex items-center gap-2">
                    <h1 class="text-base sm:text-lg font-black text-gray-900 dark:text-white tracking-tight">{{ selectedSymbol }}</h1>
                    <span
                        :class="getSymbolCategory(selectedSymbol, selectedSymbolType).color"
                        class="text-[9px] font-black px-2 py-0.5 rounded-lg uppercase tracking-wider border border-current opacity-60"
                    >
                        {{ getSymbolCategory(selectedSymbol, selectedSymbolType).label }}
                    </span>
                </div>
            </div>

            <!-- Vertical Separator -->
            <div class="h-6 w-px bg-gray-100 dark:bg-slate-800 hidden md:block"></div>

            <!-- Price & Market Info -->
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <!-- Shimmer loading -->
                <template v-if="isPriceLoading && livePrice.price === null">
                    <div class="animate-pulse flex items-center gap-3">
                        <div class="h-6 w-24 bg-gray-200 rounded-lg"></div>
                        <div class="h-6 w-16 bg-gray-100 rounded-xl"></div>
                    </div>
                </template>
                <template v-else>
                    <span class="text-base sm:text-lg font-bold text-gray-800 dark:text-slate-200 tabular-nums">
                        {{ livePrice.price !== null ? formatPrice(livePrice.price, priceFormatSymbol, selectedSymbolType) : '—' }}
                    </span>
                    <div
                        v-if="livePrice.price !== null"
                        :class="quoteSourceBadgeClass"
                        :title="quoteSourceTitle"
                        class="text-[11px] font-black px-2 py-0.5 rounded-lg border uppercase tracking-tighter shadow-sm whitespace-nowrap"
                    >
                        {{ quoteSourceBadgeText }}
                    </div>
                    <div
                        v-if="livePrice.price !== null && livePrice.change !== null && livePrice.source !== 'mt5' && livePrice.source !== 'stale' && !livePrice.isStale"
                        :class="(livePrice.change || 0) >= 0 ? 'text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 border-emerald-100 dark:border-emerald-800/50' : 'text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-900/20 border-rose-100 dark:border-rose-800/50'"
                        class="flex items-center gap-1.5 text-[10px] sm:text-xs font-bold px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-xl border tabular-nums"
                    >
                        <TrendingUp v-if="(livePrice.change || 0) >= 0" class="w-3 h-3" :stroke-width="3" />
                        <TrendingDown v-else class="w-3 h-3" :stroke-width="3" />
                        {{ formatChangePercent(livePrice.change) }}
                    </div>
                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest hidden lg:inline truncate">
                        {{ livePrice.price !== null ? quoteSourceCaption : 'No quote yet' }}
                    </span>
                </template>
            </div>

            <!-- Chart Tools Placeholder / Quick Actions -->
            <div class="flex-1" />
            <div class="flex items-center gap-3">
                <div v-if="availableIntervals.length" class="hidden lg:flex items-center gap-1 rounded-xl border border-gray-200 dark:border-slate-800 bg-gray-50 dark:bg-slate-900 p-1">
                    <button
                        v-for="interval in availableIntervals"
                        :key="interval.value"
                        type="button"
                        :title="interval.description"
                        @click="handleIntervalChange(interval.value)"
                        :class="currentInterval === interval.value
                            ? 'bg-white dark:bg-slate-700 text-indigo-600 dark:text-indigo-300 shadow-sm border-gray-200 dark:border-slate-600'
                            : 'border-transparent text-gray-500 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white hover:bg-white/70 dark:hover:bg-slate-800/80'"
                        class="min-w-8 rounded-lg border px-2 py-1.5 text-[11px] font-black tracking-tight transition-all"
                    >
                        {{ interval.label }}
                    </button>
                </div>

                <select
                    v-if="availableIntervals.length"
                    :value="currentInterval"
                    @change="handleIntervalChange($event.target.value)"
                    class="lg:hidden rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-black text-gray-700 dark:text-slate-200 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-900/40"
                >
                    <option v-for="interval in availableIntervals" :key="interval.value" :value="interval.value">
                        {{ interval.label }}
                    </option>
                </select>

                <div class="hidden xl:flex bg-gray-100 dark:bg-slate-800 p-1 rounded-xl">
                    <button class="px-3 py-1.5 text-[11px] font-bold bg-white dark:bg-slate-700 text-indigo-600 dark:text-indigo-400 rounded-lg shadow-sm">Chart</button>
                    <button class="px-3 py-1.5 text-[11px] font-bold text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-white transition-colors">Depth</button>
                </div>
                <button class="hidden xl:inline-flex p-2.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-400 dark:text-slate-500 hover:text-indigo-600 dark:hover:text-indigo-400 hover:border-indigo-200 dark:hover:border-indigo-800 transition-all">
                    <Bell class="w-4 h-4" :stroke-width="2" />
                </button>
            </div>
        </div>

        <!-- Chart Container (native TradingView interaction area) -->
        <div v-if="selectedSymbol" class="flex-1 relative overflow-hidden bg-white dark:bg-slate-950 -mt-px">
            <div id="tv_chart_container" ref="tvChartContainer" class="tv-widget-shell absolute inset-0 w-full h-full" />
        </div>

        <!-- No Symbol State -->
        <div v-else class="flex-1 flex items-center justify-center bg-gray-50/50 dark:bg-slate-900/50">
            <div class="text-center max-w-xs">
                <div class="w-24 h-24 rounded-full bg-white dark:bg-slate-800 shadow-xl shadow-indigo-100/50 dark:shadow-none flex items-center justify-center mx-auto mb-6">
                    <LineChart class="w-12 h-12 text-indigo-500 dark:text-indigo-400" :stroke-width="1.5" />
                </div>
                <h2 class="text-xl font-black text-gray-800 dark:text-white mb-2">Pilih Simbol</h2>
                <p class="text-sm text-gray-400 dark:text-slate-500 font-medium">Klik simbol di panel kiri untuk menganalisa grafik teknikal.</p>
            </div>
        </div>
    </div>
</template>

<style scoped>
:deep(.tv-widget-shell iframe) {
    height: calc(100% + 34px) !important;
    transform: translateY(-34px);
}
</style>
