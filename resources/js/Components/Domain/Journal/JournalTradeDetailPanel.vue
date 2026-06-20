<script setup>
import { computed } from 'vue';

const props = defineProps({
    trade: {
        type: Object,
        default: null,
    },
});

const formatFallback = (value, fallback = '—') => {
    if (value === null || value === undefined || value === '') {
        return fallback;
    }

    return value;
};

const formatNumber = (value, digits = 2) => {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    const number = Number(value);

    if (Number.isNaN(number)) {
        return value;
    }

    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
    }).format(number);
};

const formatPrice = (value) => formatNumber(value, 5);
const formatMoney = (value) => formatNumber(value, 2);
const formatVolume = (value) => formatNumber(value, 2);
const formatDirection = (value) => (value ? String(value).toUpperCase() : 'TRADE');

const formatDateTime = (value) => {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'short',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
};

const pnlValue = computed(() => {
    if (!props.trade) {
        return null;
    }

    return props.trade.profit_loss
        ?? props.trade.calculated_profit_loss
        ?? props.trade.gross_profit_loss
        ?? null;
});

const pnlClass = computed(() => {
    const value = Number(pnlValue.value);

    if (Number.isNaN(value) || value === 0) {
        return 'text-gray-900 dark:text-white';
    }

    return value > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400';
});

const directionClass = computed(() => {
    if (props.trade?.type === 'buy') {
        return 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-300 dark:ring-emerald-900';
    }

    if (props.trade?.type === 'sell') {
        return 'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-950/30 dark:text-rose-300 dark:ring-rose-900';
    }

    return 'bg-gray-50 text-gray-700 ring-gray-200 dark:bg-slate-950 dark:text-slate-300 dark:ring-slate-800';
});

const detailRows = computed(() => {
    if (!props.trade) {
        return [];
    }

    return [
        { label: 'Trade ID', value: `#${props.trade.id}` },
        { label: 'Status', value: formatFallback(props.trade.status) },
        { label: 'Volume', value: formatVolume(props.trade.volume) },
        { label: 'Entry Price', value: formatPrice(props.trade.entry_price) },
        { label: 'Exit Price', value: formatPrice(props.trade.exit_price) },
        { label: 'Stop Loss', value: formatPrice(props.trade.sl) },
        { label: 'Take Profit', value: formatPrice(props.trade.tp) },
        { label: 'Swap', value: formatMoney(props.trade.swap) },
        { label: 'Commission', value: formatMoney(props.trade.commission) },
        { label: 'Opened', value: formatDateTime(props.trade.opened_at) },
        { label: 'Closed', value: formatDateTime(props.trade.closed_at) },
    ];
});
</script>

<template>
    <aside class="2xl:sticky 2xl:top-24 2xl:self-start">
        <div class="min-h-[calc(100vh-15rem)] rounded-[1.5rem] border border-gray-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <template v-if="trade">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-[10px] font-black uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Trade Detail</p>
                        <h3 class="mt-1 truncate text-lg font-black text-gray-900 dark:text-white">{{ trade.symbol }}</h3>
                        <p class="mt-0.5 text-xs font-bold text-gray-400 dark:text-slate-500">#{{ trade.id }}</p>
                    </div>

                    <span class="shrink-0 rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-widest ring-1" :class="directionClass">
                        {{ formatDirection(trade.type) }}
                    </span>
                </div>

                <div class="mt-4 rounded-2xl bg-gray-50 p-3 dark:bg-slate-950/60">
                    <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500">Net PnL</p>
                    <p class="mt-1 text-2xl font-black" :class="pnlClass">{{ formatMoney(pnlValue) }}</p>
                </div>

                <div class="mt-3 divide-y divide-gray-100 dark:divide-slate-800">
                    <div v-for="row in detailRows" :key="row.label" class="flex items-center justify-between gap-4 py-2">
                        <span class="text-[10px] font-black uppercase tracking-wider text-gray-400 dark:text-slate-500">{{ row.label }}</span>
                        <span class="text-right text-xs font-bold text-gray-800 dark:text-slate-200">{{ row.value }}</span>
                    </div>
                </div>
            </template>

            <template v-else>
                <p class="text-[10px] font-black uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Trade Detail</p>
                <div class="mt-4 rounded-2xl border border-dashed border-gray-200 bg-gray-50 p-5 text-center dark:border-slate-800 dark:bg-slate-950/50">
                    <h3 class="text-sm font-black text-gray-900 dark:text-white">No trade selected</h3>
                    <p class="mt-2 text-xs leading-relaxed text-gray-500 dark:text-slate-400">
                        Choose a closed trade from the dropdown. This panel only appears in Trade Review mode.
                    </p>
                </div>
            </template>
        </div>
    </aside>
</template>
