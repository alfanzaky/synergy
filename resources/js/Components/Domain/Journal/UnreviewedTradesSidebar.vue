<script setup>
import { Deferred, Link } from '@inertiajs/vue3';
import { useFormatter } from '@/Composables/useFormatter';
import { computed } from 'vue';

const props = defineProps({
    unreviewedTrades: {
        type: Object,
        default: () => ({ data: [], meta: {}, links: [] }),
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const { formatDateTime: formatDate } = useFormatter();

const tradeList = computed(() => props.unreviewedTrades?.data || []);
const paginationMeta = computed(() => props.unreviewedTrades?.meta || {});
const currentPage = computed(() => Number(paginationMeta.value.current_page || 1));
const lastPage = computed(() => Number(paginationMeta.value.last_page || 1));
const totalTrades = computed(() => Number(paginationMeta.value.total || 0));
const hasPreviousPage = computed(() => currentPage.value > 1);
const hasNextPage = computed(() => currentPage.value < lastPage.value);

const cleanQueryParams = computed(() => {
    const q = { ...props.filters };
    delete q.unreviewed_page;
    return q;
});

const buildPageHref = (page) => {
    const targetPage = Number(page);

    if (!Number.isFinite(targetPage) || targetPage < 1 || targetPage > lastPage.value) {
        return null;
    }

    const url = new URL(window.location.href);

    Object.entries(cleanQueryParams.value).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== '') {
            url.searchParams.set(key, value);
        } else {
            url.searchParams.delete(key);
        }
    });

    url.searchParams.set('unreviewed_page', targetPage);

    return url.toString();
};

const formatVolume = (volume) => {
    if (volume === null || volume === undefined || volume === '') {
        return '—';
    }

    const num = Number(volume);

    if (Number.isNaN(num)) {
        return volume;
    }

    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(num);
};

const formatPnl = (pnl) => {
    if (pnl === null || pnl === undefined) return '—';

    const num = parseFloat(pnl);

    if (Number.isNaN(num)) return '—';

    const sign = num > 0 ? '+' : '';
    return `${sign}$${num.toFixed(2)}`;
};

const pnlClass = (pnl) => {
    if (pnl === null || pnl === undefined) return 'text-slate-500';

    const num = parseFloat(pnl);

    if (Number.isNaN(num)) return 'text-slate-500';
    if (num > 0) return 'text-emerald-600 dark:text-emerald-400';
    if (num < 0) return 'text-rose-600 dark:text-rose-400';

    return 'text-slate-500';
};
</script>

<template>
    <Deferred data="unreviewedTrades">
        <template #fallback>
            <div class="space-y-4 rounded-[2rem] border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="h-6 w-1/3 animate-pulse rounded bg-slate-200 dark:bg-slate-800" />
                <div v-for="i in 3" :key="i" class="h-20 animate-pulse rounded-2xl bg-slate-100 dark:bg-slate-800/50" />
            </div>
        </template>

        <div class="flex flex-col rounded-[2rem] border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4 dark:border-slate-800">
                <div>
                    <p class="text-xs font-black uppercase tracking-[0.22em] text-indigo-600 dark:text-indigo-300">
                        Pending Reviews
                    </p>
                    <h2 class="mt-1 text-sm font-black text-slate-950 dark:text-white">
                        Trades that need a lesson
                    </h2>
                </div>
                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-black text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                    {{ totalTrades }}
                </span>
            </div>

            <div v-if="tradeList.length > 0" class="mt-4 max-h-[420px] space-y-3 overflow-y-auto pr-1">
                <div
                    v-for="trade in tradeList"
                    :key="trade.id"
                    class="group rounded-2xl border border-slate-100 bg-slate-50/50 p-4 transition hover:border-slate-200 dark:border-slate-800/80 dark:bg-slate-950/20 dark:hover:border-slate-700"
                >
                    <div class="flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="truncate text-sm font-black text-slate-950 dark:text-white">
                                    {{ trade.symbol }}
                                </span>
                                <span
                                    class="text-[10px] font-black uppercase tracking-widest"
                                    :class="trade.type === 'buy' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                                >
                                    {{ trade.type }}
                                </span>
                                <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500">
                                    {{ formatVolume(trade.volume) }} Lots
                                </span>
                            </div>
                            <p class="mt-1 text-xs font-medium text-slate-400 dark:text-slate-500">
                                Closed: {{ formatDate(trade.closed_at) }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-3">
                            <span class="text-sm font-black" :class="pnlClass(trade.profit_loss)">
                                {{ formatPnl(trade.profit_loss) }}
                            </span>

                            <Link
                                :href="route('journal.create', { type: 'trade_review', trade_id: trade.id })"
                                class="inline-flex h-8 items-center justify-center rounded-xl bg-indigo-600 px-3 text-[10px] font-black uppercase tracking-widest text-white shadow-sm transition hover:bg-indigo-700"
                            >
                                Review
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="py-8 text-center">
                <p class="text-sm font-bold text-slate-500 dark:text-slate-400">All trades are reviewed!</p>
                <p class="mt-1 text-xs text-slate-400">Great job keeping your trading journal up to date.</p>
            </div>

            <div
                v-if="tradeList.length > 0 && lastPage > 1"
                class="mt-4 flex items-center justify-between gap-3 border-t border-slate-100 pt-3 text-xs dark:border-slate-800"
            >
                <div class="min-w-0 text-slate-500 dark:text-slate-400">
                    <span class="font-bold text-slate-700 dark:text-slate-200">Page {{ currentPage }}</span>
                    <span class="mx-1 text-slate-300 dark:text-slate-600">/</span>
                    <span>{{ lastPage }}</span>
                </div>

                <div class="flex shrink-0 items-center gap-1.5">
                    <Link
                        v-if="hasPreviousPage"
                        :href="buildPageHref(currentPage - 1)"
                        preserve-scroll
                        preserve-state
                        class="inline-flex h-8 min-w-12 items-center justify-center rounded-lg border border-slate-200 bg-white px-2 font-black text-slate-500 transition hover:bg-slate-50 hover:text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                        aria-label="Previous pending review page"
                    >
                        Prev
                    </Link>
                    <span
                        v-else
                        class="inline-flex h-8 min-w-12 cursor-not-allowed items-center justify-center rounded-lg border border-slate-100 bg-slate-50 px-2 font-black text-slate-300 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-700"
                        aria-disabled="true"
                    >
                        Prev
                    </span>

                    <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg bg-indigo-600 px-2.5 font-black text-white shadow-sm">
                        {{ currentPage }}
                    </span>

                    <Link
                        v-if="hasNextPage"
                        :href="buildPageHref(currentPage + 1)"
                        preserve-scroll
                        preserve-state
                        class="inline-flex h-8 min-w-12 items-center justify-center rounded-lg border border-slate-200 bg-white px-2 font-black text-slate-500 transition hover:bg-slate-50 hover:text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                        aria-label="Next pending review page"
                    >
                        Next
                    </Link>
                    <span
                        v-else
                        class="inline-flex h-8 min-w-12 cursor-not-allowed items-center justify-center rounded-lg border border-slate-100 bg-slate-50 px-2 font-black text-slate-300 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-700"
                        aria-disabled="true"
                    >
                        Next
                    </span>
                </div>
            </div>
        </div>
    </Deferred>
</template>
