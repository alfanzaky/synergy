<script setup>
import { computed, ref } from 'vue';
import { Info } from 'lucide-vue-next';
import { useDarkMode } from '@/Composables/useDarkMode';
import { useFormatter } from '@/Composables/useFormatter';

const props = defineProps({
    data: {
        type: Object,
        default: () => ({})
    },
    intraday: {
        type: Object,
        default: () => ({ labels: [], data: [] })
    }
});

const { isDark } = useDarkMode();
const { formatCurrency } = useFormatter();

const viewMode = ref('all'); // 'all' or 'today'

const metrics = computed(() => {
    return props.data || {
        range: '7d',
        timezone: { source: 'broker', offset: 0, label: 'UTC' },
        winRateByDuration: [],
        avgHoldTimeByResult: [],
        avgHoldTimeBySide: [],
        dayOfWeek: { pnl: [], trades: [], labels: [] },
        hourOfDay: { pnl: [], trades: [], labels: [], winRate: [], avgPnl: [] }
    };
});

const rangeLabels = {
    '1d': 'Last 24 hours',
    '7d': 'Last 7 days',
    '30d': 'Last 30 days',
    '90d': 'Last 90 days',
    '1y': 'Last 1 year',
};

const selectedRangeLabel = computed(() => rangeLabels[metrics.value?.range] || 'Selected range');
const selectedTimezoneLabel = computed(() => metrics.value?.timezone?.label || 'UTC');

const currentHodData = computed(() => {
    if (viewMode.value === 'today') {
        return {
            labels: props.intraday?.labels || [],
            pnl: props.intraday?.data || [],
            series: [
                { name: 'Today PNL', type: 'line', data: props.intraday?.data || [] }
            ]
        };
    }
    return {
        labels: metrics.value.hourOfDay.labels,
        pnl: metrics.value.hourOfDay.pnl,
        series: [
            { name: 'PNL', type: 'bar', data: metrics.value.hourOfDay.pnl },
            { name: 'Win Rate', type: 'line', data: metrics.value.hourOfDay.winRate }
        ]
    };
});

// --- Chart Options Generators ---
const getBaseChartOptions = (options = {}) => {
    const textColor = isDark.value ? '#94A3B8' : '#9CA3AF';
    const gridColor = isDark.value ? '#1E293B' : '#F3F4F6';

    return {
        chart: {
            toolbar: { show: false },
            sparkline: { enabled: false },
            background: 'transparent',
            parentHeightOffset: 0,
            fontFamily: 'inherit',
        },
        grid: {
            borderColor: gridColor,
            strokeDashArray: 4,
            padding: { left: 10, right: 10, bottom: 0 },
        },
        xaxis: {
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: {
                show: true,
                rotate: -45,
                rotateAlways: false,
                hideOverlappingLabels: true,
                style: { colors: textColor, fontSize: '10px', fontWeight: 600 }
            }
        },
        yaxis: {
            labels: {
                style: { colors: textColor, fontSize: '10px', fontWeight: 600 }
            }
        },
        dataLabels: { enabled: false },
        stroke: { curve: 'smooth', width: 2 },
        ...options
    };
};

const dowPnlOptions = computed(() => getBaseChartOptions({
    chart: { type: 'line' },
    colors: ['#6366F1'],
    xaxis: { categories: metrics.value.dayOfWeek.labels },
    tooltip: { y: { formatter: (val) => formatCurrency(val) } }
}));

const dowCountOptions = computed(() => getBaseChartOptions({
    chart: { type: 'bar' },
    colors: ['#818CF8'],
    plotOptions: { bar: { borderRadius: 4, columnWidth: '60%' } },
    xaxis: { categories: metrics.value.dayOfWeek.labels }
}));

const hodPnlOptions = computed(() => {
    const textColor = isDark.value ? '#94A3B8' : '#9CA3AF';
    const gridColor = isDark.value ? '#1E293B' : '#F3F4F6';

    return {
        chart: {
            type: 'line',
            toolbar: { show: false },
            zoom: { enabled: false }
        },
        stroke: { width: [0, 3], curve: 'smooth' },
        plotOptions: {
            bar: {
                borderRadius: 4,
                columnWidth: '60%',
                colors: {
                    ranges: [
                        { from: -1000000, to: 0, color: '#F43F5E' },
                        { from: 0.00001, to: 1000000, color: '#10B981' }
                    ]
                }
            }
        },
        grid: {
            borderColor: gridColor,
            strokeDashArray: 4,
        },
        xaxis: {
            categories: currentHodData.value.labels,
            labels: {
                rotate: -45,
                hideOverlappingLabels: true,
                style: { colors: textColor, fontSize: '10px', fontWeight: 600 }
            }
        },
        yaxis: [
            {
                title: { text: 'PNL', style: { color: textColor, fontSize: '10px' } },
                labels: {
                    style: { colors: textColor, fontSize: '10px' },
                    formatter: (val) => formatCurrency(val)
                }
            },
            {
                show: viewMode.value === 'all',
                opposite: true,
                title: { text: 'Win Rate (%)', style: { color: textColor, fontSize: '10px' } },
                min: 0,
                max: 100,
                labels: {
                    style: { colors: textColor, fontSize: '10px' },
                    formatter: (val) => val + '%'
                }
            }
        ],
        annotations: {
            xaxis: [
                {
                    x: '07:00',
                    x2: '15:00',
                    fillColor: '#FEB019',
                    opacity: 0.05,
                    label: { text: 'Tokyo', style: { fontSize: '9px', color: '#FEB019', background: 'transparent' } }
                },
                {
                    x: '14:00',
                    x2: '22:00',
                    fillColor: '#00E396',
                    opacity: 0.05,
                    label: { text: 'London', style: { fontSize: '9px', color: '#00E396', background: 'transparent' } }
                },
                {
                    x: '19:00',
                    x2: '03:00',
                    fillColor: '#775DD0',
                    opacity: 0.05,
                    label: { text: 'NY', style: { fontSize: '9px', color: '#775DD0', background: 'transparent' } }
                }
            ]
        },
        tooltip: {
            shared: true,
            intersect: false,
            y: {
                formatter: function (y, { seriesIndex }) {
                    if (typeof y !== "undefined") {
                        return seriesIndex === 0 ? formatCurrency(y) : y.toFixed(1) + "%";
                    }
                    return y;
                }
            }
        },
        legend: {
            position: 'top',
            horizontalAlign: 'right',
            labels: { colors: textColor }
        }
    };
});

const hodCountOptions = computed(() => getBaseChartOptions({
    chart: { type: 'bar' },
    colors: ['#818CF8'],
    plotOptions: { bar: { borderRadius: 4, columnWidth: '60%' } },
    xaxis: { categories: currentHodData.value.labels }
}));
</script>

<template>
    <div class="space-y-6 animate-in fade-in duration-700">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-gray-200/60 bg-white px-5 py-4 dark:border-slate-800 dark:bg-slate-900">
            <div>
                <p class="text-[10px] font-black uppercase tracking-[0.24em] text-slate-400 dark:text-slate-500">Time Metrics Scope</p>
                <h3 class="mt-1 text-sm font-black text-gray-900 dark:text-white">{{ selectedRangeLabel }} · Broker time {{ selectedTimezoneLabel }}</h3>
            </div>
            <p class="max-w-xl text-xs font-semibold text-slate-500 dark:text-slate-400">
                Duration, weekday, and hour-of-day patterns follow the dashboard range filter and the selected portfolio's broker/server timezone. Today mode remains a live intraday snapshot.
            </p>
        </div>

        <!-- Top Summary Row -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Win-rate By Duration -->
            <div class="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-gray-100 dark:border-slate-800 flex flex-col justify-between">
                <h4 class="text-xs font-bold text-gray-900 dark:text-white mb-6 antialiased">Win-rate By Duration</h4>
                <div class="space-y-4">
                    <div v-for="item in metrics.winRateByDuration" :key="item.label" class="space-y-1.5">
                        <div class="flex justify-between text-[10px] font-bold uppercase tracking-wider text-slate-400">
                            <span>{{ item.label }}</span>
                            <span>{{ item.value }}%</span>
                        </div>
                        <div class="h-2 w-full bg-gray-50 dark:bg-slate-800 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-1000" :class="item.color" :style="{ width: `${item.value}%` }"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Average Hold Time (Wins/Losses) -->
            <div class="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-gray-100 dark:border-slate-800 flex flex-col justify-between">
                <h4 class="text-xs font-bold text-gray-900 dark:text-white mb-6 antialiased">Average Hold Time</h4>
                <div class="space-y-4">
                    <div v-for="item in metrics.avgHoldTimeByResult" :key="item.label" class="space-y-1.5">
                        <div class="flex justify-between text-[10px] font-bold uppercase tracking-wider text-slate-400">
                            <span>{{ item.label }}</span>
                            <span>{{ item.value }}</span>
                        </div>
                        <div class="h-2 w-full bg-gray-50 dark:bg-slate-800 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-1000" :class="item.color" :style="{ width: `${item.percent || 0}%` }"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Average Hold Time (Longs/Shorts) -->
            <div class="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-gray-100 dark:border-slate-800 flex flex-col justify-between">
                <h4 class="text-xs font-bold text-gray-900 dark:text-white mb-6 antialiased">Average Hold Time</h4>
                <div class="space-y-4">
                    <div v-for="item in metrics.avgHoldTimeBySide" :key="item.label" class="space-y-1.5">
                        <div class="flex justify-between text-[10px] font-bold uppercase tracking-wider text-slate-400">
                            <span>{{ item.label }}</span>
                            <span>{{ item.value }}</span>
                        </div>
                        <div class="h-2 w-full bg-gray-50 dark:bg-slate-800 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-1000" :class="item.color" :style="{ width: `${item.percent || 0}%` }"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Day of Week Charts -->
        <div class="space-y-4">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white tracking-tight">Day of Week</h3>
                <Info class="w-3 h-3 text-slate-300" />
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- PNL by DOW -->
                <div class="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-gray-200/60 dark:border-slate-800">
                    <h5 class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-6">PNL</h5>
                    <div class="h-48">
                        <apexchart type="line" height="100%" :options="dowPnlOptions" :series="[{ name: 'PNL', data: metrics.dayOfWeek.pnl }]" />
                    </div>
                </div>
                <!-- Trades by DOW -->
                <div class="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-gray-200/60 dark:border-slate-800">
                    <h5 class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-6">Number of Trades</h5>
                    <div class="h-48">
                        <apexchart type="bar" height="100%" :options="dowCountOptions" :series="[{ name: 'Trades', data: metrics.dayOfWeek.trades }]" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Hour of Day Charts -->
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white tracking-tight">Hour of Day</h3>
                    <Info class="w-3 h-3 text-slate-300" />
                </div>
                <!-- Toggle Mode -->
                <div class="flex bg-gray-100 dark:bg-slate-800 p-1 rounded-xl">
                    <button
                        @click="viewMode = 'all'"
                        :class="['px-3 py-1.5 text-[10px] font-bold rounded-lg transition-all', viewMode === 'all' ? 'bg-white dark:bg-slate-700 text-indigo-600 dark:text-indigo-400 shadow-sm' : 'text-slate-400']"
                    >
                        Selected Range
                    </button>
                    <button
                        @click="viewMode = 'today'"
                        :class="['px-3 py-1.5 text-[10px] font-bold rounded-lg transition-all', viewMode === 'today' ? 'bg-white dark:bg-slate-700 text-indigo-600 dark:text-indigo-400 shadow-sm' : 'text-slate-400']"
                    >
                        Today Live
                    </button>
                </div>
            </div>

            <div :class="['grid gap-6', viewMode === 'all' ? 'grid-cols-1 lg:grid-cols-2' : 'grid-cols-1']">
                <!-- PNL by HOD -->
                <div class="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-gray-200/60 dark:border-slate-800">
                    <h5 class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-6">
                        {{ viewMode === 'all' ? `${selectedRangeLabel} PNL & Win Rate` : 'Today Cumulative PNL Progress' }}
                    </h5>
                    <div class="h-64">
                        <apexchart
                            type="line"
                            height="100%"
                            :options="hodPnlOptions"
                            :series="currentHodData.series"
                        />
                    </div>
                </div>
                <!-- Trades by HOD -->
                <div v-if="viewMode === 'all'" class="bg-white dark:bg-slate-900 p-6 rounded-3xl border border-gray-200/60 dark:border-slate-800">
                    <h5 class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-6">Number of Trades</h5>
                    <div class="h-64">
                        <apexchart type="bar" height="100%" :options="hodCountOptions" :series="[{ name: 'Trades', data: metrics.hourOfDay.trades }]" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
