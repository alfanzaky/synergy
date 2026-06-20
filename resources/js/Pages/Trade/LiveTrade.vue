<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import FilterBar from '@/Components/Shared/FilterBar.vue';
import Table from '@/Components/Common/Table.vue';
import { TrendingUp, RefreshCw } from 'lucide-vue-next';
import { useMt5Trade } from '@/Composables/useMt5Trade';
import { useFormatter } from '@/Composables/useFormatter';
import { usePriceFeed } from '@/Composables/usePriceFeed';
import { toRef, ref, onMounted, onUnmounted, watch } from 'vue';
import { useMt5 } from '@/Composables/useMt5';

const props = defineProps({
  trades: { type: Object, default: () => ({ data: [], links: [] }) },
  pendingOrders: { type: Object, default: () => ({ data: [] }) },
  filters: { type: Object, default: () => ({}) },
});

const { displayTrades, displayPendingOrders, getTradeView, getOrderDistance, selectedSymbol, selectSymbol } = useMt5Trade(toRef(props, 'trades'), toRef(props, 'pendingOrders'));
const { formatCurrency, formatDateTime: formatDate, formatPnl, displayTimezone } = useFormatter();
const displayTimezoneLabel = displayTimezone();
const { startPriceFeed, stopPriceFeed } = usePriceFeed();
const { tradeEventTrigger, isConnected } = useMt5();
const isRefreshing = ref(false);
let pollInterval = null;

const liveTradeFilterFields = [
  { key: 'symbol', label: 'Symbol', type: 'text', placeholder: 'EURUSD' },
  { key: 'type', label: 'Type', type: 'select', options: [{ value: '', label: 'All types' }, { value: 'buy', label: 'Buy' }, { value: 'sell', label: 'Sell' }] },
];

const reloadData = () => router.reload({ only: ['trades', 'pendingOrders'], preserveScroll: true, preserveState: true });

const manualRefresh = () => {
  if (isRefreshing.value) return;
  isRefreshing.value = true;
  router.reload({ only: ['trades', 'pendingOrders'], preserveScroll: true, preserveState: true, onFinish: () => { isRefreshing.value = false; } });
};

onMounted(() => {
  startPriceFeed(() => displayTrades.value.map(t => ({ symbol: t.symbol, type: 'unknown' })));
  pollInterval = setInterval(() => { if (!isConnected.value) reloadData(); }, 3000);
});

onUnmounted(() => {
  stopPriceFeed();
  if (pollInterval) clearInterval(pollInterval);
});

watch(tradeEventTrigger, reloadData);
</script>

<template>
  <Head title="Live Trades" />
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div class="sticky -top-0 sm:-top-6 z-30 bg-white/70 dark:bg-slate-950/70 backdrop-blur-xl -mx-6 -mt-6 mb-8 px-4 sm:px-6 h-auto sm:h-[72px] py-4 sm:py-0 shadow-[0_1px_3px_rgba(0,0,0,0.05)] border-b border-gray-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-emerald-600 flex items-center justify-center shadow-lg shadow-emerald-100 dark:shadow-emerald-950/30">
            <TrendingUp class="w-5 h-5 text-white" :stroke-width="2.5" />
          </div>
          <div>
            <h1 class="text-sm font-bold text-gray-900 dark:text-white leading-none">Live Trades</h1>
            <p class="text-[10px] text-gray-400 dark:text-slate-500 font-bold mt-1.5 leading-none uppercase tracking-widest">
              {{ $page.props.currentPortfolio?.name || 'All Active Accounts' }} · Display {{ displayTimezoneLabel }}
            </p>
          </div>
        </div>
        <div class="flex items-center gap-3">
          <button id="btn-manual-refresh-trades" @click="manualRefresh" :disabled="isRefreshing" class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 transition-all duration-150 disabled:opacity-50" title="Refresh data dari database">
            <RefreshCw class="w-3.5 h-3.5 transition-transform duration-500" :class="{ 'animate-spin': isRefreshing }" />
            <span class="hidden sm:inline">Refresh</span>
          </button>
          <FilterBar :fields="liveTradeFilterFields" :initialFilters="filters" routeName="trades.index" />
        </div>
      </div>

      <Table title="Open Positions" :dataQuery="{ ...trades, data: displayTrades }" emptyTitle="No open trades found" emptyMessage="Open positions will float here while active.">
        <template #header>
          <th class="px-6 py-4 font-semibold text-left">Symbol</th>
          <th class="px-6 py-4 font-semibold text-left">Type</th>
          <th class="px-6 py-4 font-semibold text-left">Started At</th>
          <th class="px-6 py-4 font-semibold text-right">Volume</th>
          <th class="px-6 py-4 font-semibold text-right">Entry</th>
          <th class="px-6 py-4 font-semibold text-right">SL</th>
          <th class="px-6 py-4 font-semibold text-right">TP</th>
          <th class="px-6 py-4 font-semibold text-right">Current Price</th>
          <th class="px-6 py-4 font-semibold text-right">Live P/L</th>
        </template>
        <template #row="{ item: trade }">
          <td class="px-6 py-4 whitespace-nowrap"><button @click="selectSymbol(trade.symbol)" class="font-bold text-slate-900 dark:text-white border shadow-sm px-2.5 py-1 rounded-md text-xs transition-all duration-150" :class="selectedSymbol === trade.symbol ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-900/25 ring-2 ring-indigo-500/20' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:border-indigo-500'">{{ trade.symbol }}</button></td>
          <td class="px-6 py-4 whitespace-nowrap"><span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide border w-fit" :class="trade.type === 'buy' ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 border-emerald-100 dark:border-emerald-800/50' : 'bg-rose-50 dark:bg-rose-900/20 text-rose-700 dark:text-rose-400 border-rose-100 dark:border-rose-800/50'">{{ trade.type === 'buy' ? 'Long' : 'Short' }}</span><span v-if="trade.is_virtual" class="ml-2 text-[9px] font-bold text-indigo-500 uppercase tracking-tighter">Syncing...</span></td>
          <td class="px-6 py-4 whitespace-nowrap text-slate-700 dark:text-slate-300 font-medium text-xs"><div>{{ formatDate(trade.opened_at) }}</div><div class="mt-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">{{ displayTimezoneLabel }}</div></td>
          <td class="px-6 py-4 whitespace-nowrap text-right text-slate-700 dark:text-slate-300 font-medium">{{ trade.volume }}</td>
          <td class="px-6 py-4 whitespace-nowrap text-right text-xs"><div class="text-slate-900 dark:text-white font-medium">{{ formatCurrency(trade.entry_price, trade.portfolio?.currency) }}</div></td>
          <td class="px-6 py-4 whitespace-nowrap text-right text-xs"><div class="text-rose-600 dark:text-rose-400 font-semibold">{{ formatCurrency(getTradeView(trade)._sl, trade.portfolio?.currency) }}</div></td>
          <td class="px-6 py-4 whitespace-nowrap text-right text-xs"><div class="text-emerald-600 dark:text-emerald-400 font-semibold">{{ formatCurrency(getTradeView(trade)._tp, trade.portfolio?.currency) }}</div></td>
          <td class="px-6 py-4 whitespace-nowrap text-right text-xs"><div class="text-slate-900 dark:text-white font-bold">{{ getTradeView(trade)._currentPrice ? formatCurrency(getTradeView(trade)._currentPrice, trade.portfolio?.currency) : 'N/A' }}</div></td>
          <td class="px-6 py-4 whitespace-nowrap text-right font-bold text-sm"><div :class="getTradeView(trade)._liveProfit >= 0 ? 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-100 dark:border-emerald-800/50 px-3 py-1.5 rounded-lg shadow-sm inline-block' : 'text-rose-700 dark:text-rose-400 bg-rose-50 dark:bg-rose-900/20 border border-rose-100 dark:border-rose-800/50 px-3 py-1.5 rounded-lg shadow-sm inline-block'">{{ formatPnl(getTradeView(trade)._liveProfit, trade.portfolio?.currency) }}</div></td>
        </template>
      </Table>

      <Table title="Pending Orders" :dataQuery="{ data: displayPendingOrders }" emptyTitle="No pending orders" emptyMessage="Limit and stop orders from MT5 will appear here when active.">
        <template #header>
          <th class="px-6 py-4 font-semibold text-left">Symbol</th>
          <th class="px-6 py-4 font-semibold text-left">Type</th>
          <th class="px-6 py-4 font-semibold text-right">Volume</th>
          <th class="px-6 py-4 font-semibold text-right">Order Price</th>
          <th class="px-6 py-4 font-semibold text-right">SL</th>
          <th class="px-6 py-4 font-semibold text-right">TP</th>
          <th class="px-6 py-4 font-semibold text-left">Placed Time</th>
          <th class="px-6 py-4 font-semibold text-center">Status</th>
          <th class="px-6 py-4 font-semibold text-right">Distance to Market</th>
        </template>
        <template #row="{ item: order }">
          <td class="px-6 py-4 whitespace-nowrap"><button @click="selectSymbol(order.symbol)" class="font-bold text-slate-900 dark:text-white border shadow-sm px-2.5 py-1 rounded-md text-xs transition-all duration-150" :class="selectedSymbol === order.symbol ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-900/25 ring-2 ring-indigo-500/20' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:border-indigo-500'">{{ order.symbol }}</button></td>
          <td class="px-6 py-4 whitespace-nowrap"><span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide border w-fit" :class="order.type.includes('buy') ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 border-emerald-100 dark:border-emerald-800/50' : 'bg-rose-50 dark:bg-rose-900/20 text-rose-700 dark:text-rose-400 border-rose-100 dark:border-rose-800/50'">{{ order.type_label }}</span></td>
          <td class="px-6 py-4 whitespace-nowrap text-right text-slate-700 dark:text-slate-300 font-medium">{{ order.volume }}</td>
          <td class="px-6 py-4 whitespace-nowrap text-right text-xs text-slate-900 dark:text-white font-semibold">{{ formatCurrency(order.price_order, $page.props.currentPortfolio?.currency) }}</td>
          <td class="px-6 py-4 whitespace-nowrap text-right text-xs"><div class="text-rose-600 dark:text-rose-400 font-semibold">{{ order.sl ? formatCurrency(order.sl, $page.props.currentPortfolio?.currency) : '—' }}</div></td>
          <td class="px-6 py-4 whitespace-nowrap text-right text-xs"><div class="text-emerald-600 dark:text-emerald-400 font-semibold">{{ order.tp ? formatCurrency(order.tp, $page.props.currentPortfolio?.currency) : '—' }}</div></td>
          <td class="px-6 py-4 whitespace-nowrap text-slate-700 dark:text-slate-300 font-medium text-xs"><div>{{ order.placed_at ? formatDate(order.placed_at) : '—' }}</div><div v-if="order.placed_at" class="mt-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">{{ displayTimezoneLabel }}</div></td>
          <td class="px-6 py-4 whitespace-nowrap text-center"><span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider" :class="order.is_live ? 'bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-400 border border-indigo-100/50 dark:border-indigo-850' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400'"><span class="w-1.5 h-1.5 rounded-full" :class="order.is_live ? 'bg-indigo-500 animate-pulse' : 'bg-slate-400'"></span>{{ order.is_live ? 'Live' : 'Synced' }}</span></td>
          <td class="px-6 py-4 whitespace-nowrap text-right text-xs font-semibold text-slate-700 dark:text-slate-300">{{ getOrderDistance(order) ? formatCurrency(getOrderDistance(order), $page.props.currentPortfolio?.currency) : '—' }}</td>
        </template>
      </Table>
    </div>
  </AuthenticatedLayout>
</template>
