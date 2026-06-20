<script setup>
import { computed } from 'vue';
import { Deferred } from '@inertiajs/vue3';
import DeferredFallback from '@/Components/Shared/DeferredFallback.vue';
import { useFormatter } from '@/Composables/useFormatter';
import { useDarkMode } from '@/Composables/useDarkMode';

const props = defineProps({
    dailyPnl: {
        type: Object,
        default: () => ({
            labels: [],
            data: [],
            range: '7d',
        }),
    },
});

const { formatCurrency } = useFormatter();
const { isDark } = useDarkMode();

const roundMoney = (value) => {
    const number = Number(value);

    if (!Number.isFinite(number)) return 0;

    return Number(number.toFixed(2));
};

const formatChartCurrency = (value) => formatCurrency(roundMoney(value));

const labels = computed(() => (
    Array.isArray(props.dailyPnl?.labels)
        ? props.dailyPnl.labels
        : []
));

const values = computed(() => (
    Array.isArray(props.dailyPnl?.data)
        ? props.dailyPnl.data.map((value) => roundMoney(value))
        : []
));

const selectedRange = computed(() => props.dailyPnl?.range || '7d');

const rawRows = computed(() => labels.value.map((label, index) => ({
    label,
    pnl: values.value[index] ?? 0,
})));

const bucketMode = computed(() => {
    if (selectedRange.value === '1y' || rawRows.value.length > 120) {
        return 'monthly';
    }

    if (selectedRange.value === '90d' || rawRows.value.length > 45) {
        return 'weekly';
    }

    return 'daily';
});

const bucketSize = computed(() => {
    if (bucketMode.value === 'monthly') return 30;
    if (bucketMode.value === 'weekly') return 7;

    return 1;
});

const bucketLabel = (bucket) => {
    if (!bucket.length) return '';

    const first = bucket[0].label;
    const last = bucket[bucket.length - 1].label;

    if (first === last) return first;

    return `${first}–${last}`;
};

const chartRows = computed(() => {
    let cumulative = 0;

    if (bucketMode.value === 'daily') {
        return rawRows.value.map((row) => {
            const pnl = roundMoney(row.pnl);
            cumulative = roundMoney(cumulative + pnl);

            return {
                label: row.label,
                pnl,
                cumulative,
                count: pnl !== 0 ? 1 : 0,
            };
        });
    }

    const buckets = [];

    rawRows.value.forEach((row, index) => {
        const bucketIndex = Math.floor(index / bucketSize.value);

        if (!buckets[bucketIndex]) {
            buckets[bucketIndex] = [];
        }

        buckets[bucketIndex].push(row);
    });

    return buckets.map((bucket) => {
        const pnl = roundMoney(bucket.reduce((total, row) => total + row.pnl, 0));
        cumulative = roundMoney(cumulative + pnl);

        return {
            label: bucketLabel(bucket),
            pnl,
            cumulative,
            count: bucket.filter((row) => row.pnl !== 0).length,
        };
    });
});

const hasChartData = computed(() => labels.value.length > 0);

const hasDailyPnlData = computed(() => (
    values.value.some((value) => value !== 0)
));

const tradingDays = computed(() => values.value.filter((value) => value !== 0));
const winningDays = computed(() => values.value.filter((value) => value > 0));
const losingDays = computed(() => values.value.filter((value) => value < 0));

const totalPnl = computed(() => roundMoney(values.value.reduce((total, value) => total + value, 0)));
const averagePnl = computed(() => (
    tradingDays.value.length > 0
        ? roundMoney(totalPnl.value / tradingDays.value.length)
        : 0
));

const winRate = computed(() => (
    tradingDays.value.length > 0
        ? (winningDays.value.length / tradingDays.value.length) * 100
        : 0
));

const grossProfit = computed(() => roundMoney(winningDays.value.reduce((total, value) => total + value, 0)));
const grossLoss = computed(() => roundMoney(Math.abs(losingDays.value.reduce((total, value) => total + value, 0))));
const profitFactor = computed(() => {
    if (grossLoss.value === 0) {
        return grossProfit.value > 0 ? '∞' : '0.00';
    }

    return (grossProfit.value / grossLoss.value).toFixed(2);
});

const bestDay = computed(() => {
    if (!rawRows.value.length) return null;

    return rawRows.value.reduce((best, row) => (
        row.pnl > best.pnl ? row : best
    ), rawRows.value[0]);
});

const worstDay = computed(() => {
    if (!rawRows.value.length) return null;

    return rawRows.value.reduce((worst, row) => (
        row.pnl < worst.pnl ? row : worst
    ), rawRows.value[0]);
});

const trendLabel = computed(() => {
    if (!hasDailyPnlData.value) return 'No closed-trade PnL yet';

    if (totalPnl.value > 0) return 'Net profitable period';
    if (totalPnl.value < 0) return 'Net losing period';

    return 'Flat period';
});

const trendClass = computed(() => {
    if (totalPnl.value > 0) return 'text-emerald-600 dark:text-emerald-300';
    if (totalPnl.value < 0) return 'text-rose-600 dark:text-rose-300';

    return 'text-slate-500 dark:text-slate-300';
});

const viewMode = computed(() => {
    const modes = {
        daily: {
            label: 'Daily view',
            helper: `${chartRows.value.length} daily points`,
        },
        weekly: {
            label: 'Weekly buckets',
            helper: `${chartRows.value.length} grouped points from ${labels.value.length} days`,
        },
        monthly: {
            label: '30-day buckets',
            helper: `${chartRows.value.length} grouped points from ${labels.value.length} days`,
        },
    };

    return modes[bucketMode.value] || modes.daily;
});

const summaryCards = computed(() => [
    {
        label: 'Total PnL',
        value: formatChartCurrency(totalPnl.value),
        helper: trendLabel.value,
        valueClass: trendClass.value,
    },
    {
        label: 'Win days',
        value: `${winningDays.value.length}/${tradingDays.value.length}`,
        helper: `${winRate.value.toFixed(0)}% daily win rate`,
        valueClass: 'text-slate-900 dark:text-white',
    },
    {
        label: 'Avg day',
        value: formatChartCurrency(averagePnl.value),
        helper: `Profit factor ${profitFactor.value}`,
        valueClass: averagePnl.value >= 0
            ? 'text-emerald-600 dark:text-emerald-300'
            : 'text-rose-600 dark:text-rose-300',
    },
    {
        label: 'Best / worst day',
        value: bestDay.value && worstDay.value
            ? `${formatChartCurrency(bestDay.value.pnl)} / ${formatChartCurrency(worstDay.value.pnl)}`
            : '—',
        helper: bestDay.value && worstDay.value
            ? `${bestDay.value.label} · ${worstDay.value.label}`
            : 'No closed trades yet',
        valueClass: 'text-slate-900 dark:text-white',
    },
]);

const chartHeight = computed(() => (
    chartRows.value.length > 16 ? 360 : 330
));

const chartOptions = computed(() => {
    const textColor = isDark.value ? '#CBD5E1' : '#64748B';
    const mutedTextColor = isDark.value ? '#94A3B8' : '#94A3B8';
    const gridColor = isDark.value ? '#334155' : '#E2E8F0';
    const zeroLineColor = isDark.value ? '#64748B' : '#94A3B8';
    const positiveColor = '#10B981';
    const negativeColor = '#F43F5E';
    const cumulativeColor = '#6366F1';
    const pointCount = chartRows.value.length;

    return {
        chart: {
            type: 'line',
            height: chartHeight.value,
            toolbar: {
                show: false,
            },
            zoom: {
                enabled: false,
            },
            animations: {
                enabled: true,
                speed: 400,
            },
            background: 'transparent',
            theme: {
                mode: isDark.value ? 'dark' : 'light',
            },
        },
        stroke: {
            width: [0, 3],
            curve: 'smooth',
        },
        plotOptions: {
            bar: {
                borderRadius: pointCount > 18 ? 3 : 5,
                columnWidth: pointCount > 18 ? '70%' : pointCount > 10 ? '54%' : '42%',
                colors: {
                    ranges: [
                        {
                            from: -100000000000,
                            to: -0.000001,
                            color: negativeColor,
                        },
                        {
                            from: 0,
                            to: 100000000000,
                            color: positiveColor,
                        },
                    ],
                },
            },
        },
        colors: [positiveColor, cumulativeColor],
        fill: {
            type: ['solid', 'gradient'],
            opacity: [0.9, 1],
            gradient: {
                shadeIntensity: 0.35,
                opacityFrom: 0.45,
                opacityTo: 0.08,
                stops: [0, 90, 100],
            },
        },
        markers: {
            size: [0, pointCount > 18 ? 0 : 3],
            strokeWidth: 0,
            hover: {
                size: 5,
            },
        },
        dataLabels: {
            enabled: false,
        },
        grid: {
            borderColor: gridColor,
            strokeDashArray: 4,
            padding: {
                left: 4,
                right: 12,
            },
            xaxis: {
                lines: {
                    show: false,
                },
            },
            yaxis: {
                lines: {
                    show: true,
                },
            },
        },
        annotations: {
            yaxis: [
                {
                    y: 0,
                    borderColor: zeroLineColor,
                    strokeDashArray: 4,
                },
            ],
        },
        xaxis: {
            categories: chartRows.value.map((row) => row.label),
            tooltip: {
                enabled: false,
            },
            labels: {
                rotate: pointCount > 12 ? -20 : 0,
                trim: true,
                hideOverlappingLabels: true,
                style: {
                    colors: textColor,
                    fontSize: '11px',
                    fontWeight: 700,
                },
            },
            axisBorder: {
                show: false,
            },
            axisTicks: {
                show: false,
            },
        },
        yaxis: [
            {
                title: {
                    text: bucketMode.value === 'daily' ? 'Daily PnL' : 'Grouped PnL',
                    style: {
                        color: mutedTextColor,
                        fontSize: '11px',
                        fontWeight: 800,
                    },
                },
                labels: {
                    formatter: (value) => formatChartCurrency(value),
                    style: {
                        colors: textColor,
                        fontSize: '11px',
                        fontWeight: 700,
                    },
                },
            },
            {
                opposite: true,
                title: {
                    text: 'Cumulative',
                    style: {
                        color: mutedTextColor,
                        fontSize: '11px',
                        fontWeight: 800,
                    },
                },
                labels: {
                    formatter: (value) => formatChartCurrency(value),
                    style: {
                        colors: textColor,
                        fontSize: '11px',
                        fontWeight: 700,
                    },
                },
            },
        ],
        legend: {
            show: true,
            position: 'top',
            horizontalAlign: 'right',
            fontSize: '11px',
            fontWeight: 800,
            labels: {
                colors: textColor,
            },
            markers: {
                width: 8,
                height: 8,
                radius: 8,
            },
        },
        tooltip: {
            shared: true,
            intersect: false,
            theme: isDark.value ? 'dark' : 'light',
            y: {
                formatter: (value) => formatChartCurrency(value),
            },
        },
    };
});

const series = computed(() => [
    {
        name: bucketMode.value === 'daily' ? 'Daily PnL' : 'Grouped PnL',
        type: 'column',
        data: chartRows.value.map((row) => roundMoney(row.pnl)),
    },
    {
        name: 'Cumulative PnL',
        type: 'line',
        data: chartRows.value.map((row) => roundMoney(row.cumulative)),
    },
]);
</script>

<template>
    <Deferred data="dailyPnl">
        <template #fallback>
            <div class="rounded-2xl border border-gray-200/60 bg-white p-6 dark:border-slate-700/70 dark:bg-slate-800/70">
                <DeferredFallback
                    type="chart"
                    label="Generating chart..."
                />
            </div>
        </template>

        <div class="rounded-2xl border border-gray-200/60 bg-white p-5 dark:border-slate-700/70 dark:bg-slate-800/70 lg:p-6">
            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <div class="h-4 w-1 rounded-full bg-indigo-500"></div>

                        <h3 class="text-sm font-bold tracking-tight text-gray-900 dark:text-white">
                            Daily PnL Performance
                        </h3>
                    </div>

                    <p class="text-xs font-medium text-slate-500 dark:text-slate-300">
                        Daily net PnL with cumulative progress. Longer ranges are grouped for readability.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="rounded-full border border-indigo-100 bg-indigo-50 px-3 py-1 text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-300">
                        {{ viewMode.label }}
                    </div>

                    <div
                        v-if="!hasDailyPnlData"
                        class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:border-slate-700 dark:bg-slate-900/50 dark:text-slate-500"
                    >
                        No closed-trade PnL yet
                    </div>
                </div>
            </div>

            <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div
                    v-for="card in summaryCards"
                    :key="card.label"
                    class="rounded-xl border border-slate-200/70 bg-slate-50/80 p-3 dark:border-slate-700/70 dark:bg-slate-900/45"
                >
                    <div class="text-[10px] font-black uppercase tracking-widest text-slate-400 dark:text-slate-500">
                        {{ card.label }}
                    </div>

                    <div
                        class="mt-2 truncate text-sm font-black tracking-tight"
                        :class="card.valueClass"
                    >
                        {{ card.value }}
                    </div>

                    <div class="mt-1 truncate text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                        {{ card.helper }}
                    </div>
                </div>
            </div>

            <div class="mb-4 rounded-xl border border-slate-200/70 bg-slate-50/70 px-3 py-2 text-[11px] font-semibold text-slate-500 dark:border-slate-700/70 dark:bg-slate-900/40 dark:text-slate-400">
                {{ viewMode.helper }}. Summary cards still use raw daily data.
            </div>

            <div
                class="relative"
                :style="{ minHeight: `${chartHeight}px` }"
            >
                <div
                    class="flex h-full w-full items-center justify-center"
                    :style="{ minHeight: `${chartHeight}px` }"
                >
                    <apexchart
                        v-if="hasChartData"
                        type="line"
                        :height="chartHeight"
                        width="100%"
                        :options="chartOptions"
                        :series="series"
                        class="h-full w-full"
                    />

                    <div
                        v-else
                        class="flex flex-col items-center justify-center gap-3 text-slate-300"
                    >
                        <svg
                            class="h-10 w-10"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"
                            />
                        </svg>

                        <span class="text-[11px] font-bold uppercase tracking-widest">
                            No trade data yet
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </Deferred>
</template>