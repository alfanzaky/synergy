<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Deferred, Link } from '@inertiajs/vue3';
import FilterBar from '@/Components/Shared/FilterBar.vue';
import Table from '@/Components/Common/Table.vue';
import { useFormatter } from '@/Composables/useFormatter';
import { CheckCircle, FilePenLine } from 'lucide-vue-next';

const props = defineProps({
  trades: {
    type: Object,
    default: () => ({ data: [], links: [] })
  },
  filters: {
    type: Object,
    default: () => ({})
  }
});

const { formatCurrency, formatDateTime: formatDate, formatPnl, displayTimezone } = useFormatter();
const displayTimezoneLabel = displayTimezone();

const finishedTradeFilterFields = [
  {
    key: 'symbol',
    label: 'Symbol',
    type: 'text',
    placeholder: 'XAUUSD',
  },
  {
    key: 'type',
    label: 'Type',
    type: 'select',
    options: [
      { value: '', label: 'All types' },
      { value: 'buy', label: 'Buy' },
      { value: 'sell', label: 'Sell' },
    ],
  },
  {
    key: 'start_date',
    label: 'From',
    type: 'date',
  },
  {
    key: 'end_date',
    label: 'To',
    type: 'date',
  },
];
</script>

<template>
  <Head title="Finished Trades" />

  <AuthenticatedLayout>
    <div class="space-y-6">
      <div class="sticky -top-6 z-30 bg-white/70 dark:bg-slate-950/70 backdrop-blur-xl -mx-6 -mt-6 mb-8 px-4 sm:px-6 h-[72px] shadow-[0_1px_3px_rgba(0,0,0,0.05)] border-b border-gray-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-orange-500 flex items-center justify-center shadow-lg shadow-orange-100 dark:shadow-orange-950/30">
            <CheckCircle class="w-5 h-5 text-white" :stroke-width="2.5" />
          </div>
          <div>
            <h1 class="text-sm font-bold text-gray-900 dark:text-white leading-none">Finished Trades</h1>
            <p class="text-[10px] text-gray-400 dark:text-slate-500 font-bold mt-1.5 leading-none uppercase tracking-widest">
              Historical Performance Tracker · Display {{ displayTimezoneLabel }}
            </p>
          </div>
        </div>

        <div class="flex items-center gap-3">
          <FilterBar
            :fields="finishedTradeFilterFields"
            :initialFilters="filters"
            routeName="trades.history"
          />
        </div>
      </div>

      <Deferred data="trades">
        <template #fallback>
          <div class="bg-white dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-800 overflow-hidden shadow-sm">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-800/50">
              <div class="h-5 w-32 bg-gray-200 dark:bg-slate-700 animate-pulse rounded"></div>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-slate-800">
              <div v-for="i in 5" :key="i" class="px-6 py-8 flex justify-between items-center animate-pulse">
                <div class="flex gap-4 items-center">
                  <div class="w-10 h-10 bg-gray-100 dark:bg-slate-800 rounded-full"></div>
                  <div class="space-y-2">
                    <div class="h-4 w-24 bg-gray-100 dark:bg-slate-800 rounded"></div>
                    <div class="h-3 w-32 bg-gray-50 dark:bg-slate-900 rounded"></div>
                  </div>
                </div>
                <div class="h-6 w-20 bg-gray-100 dark:bg-slate-800 rounded"></div>
              </div>
            </div>
          </div>
        </template>

        <Table
          title="Trade History"
          :dataQuery="trades"
          emptyTitle="No trading history found"
          emptyMessage="Closed trades will automatically appear here."
        >
          <template #header>
            <th class="px-6 py-4 font-semibold">Portfolio Name</th>
            <th class="px-6 py-4 font-semibold">Symbol</th>
            <th class="px-6 py-4 font-semibold">Type</th>
            <th class="px-6 py-4 font-semibold">Date & Time</th>
            <th class="px-6 py-4 font-semibold text-right">Volume</th>
            <th class="px-6 py-4 font-semibold text-right">Target Range</th>
            <th class="px-6 py-4 font-semibold text-right">Net PNL</th>
            <th class="px-6 py-4 font-semibold text-right">Review</th>
          </template>

          <template #row="{ item: trade }">
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="flex items-center gap-2">
                <div class="w-2 h-2 rounded-full border border-current" :class="trade.type === 'buy' ? 'text-emerald-500' : 'text-rose-500'"></div>
                <span class="font-medium text-slate-700 dark:text-slate-300">{{ trade.portfolio?.name || 'Unknown' }}</span>
              </div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <span class="font-bold text-slate-900 dark:text-white border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-sm px-2.5 py-1 rounded-md text-xs">
                {{ trade.symbol }}
              </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <span
                class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide border"
                :class="trade.type === 'buy'
                  ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 border-emerald-100 dark:border-emerald-800/50'
                  : 'bg-rose-50 dark:bg-rose-900/20 text-rose-700 dark:text-rose-400 border-rose-100 dark:border-rose-800/50'"
              >
                {{ trade.type === 'buy' ? 'Long' : 'Short' }}
              </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <div class="text-slate-700 dark:text-slate-300">In: <span class="text-slate-500 dark:text-slate-400 font-medium">{{ formatDate(trade.opened_at) }}</span></div>
              <div class="text-slate-700 dark:text-slate-300 mt-1">Out: <span class="text-slate-500 dark:text-slate-400 font-medium">{{ formatDate(trade.closed_at) }}</span></div>
              <div class="mt-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">{{ displayTimezoneLabel }}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-right text-slate-700 dark:text-slate-300 font-medium">
              {{ trade.volume }} Lots
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-right">
              <div class="text-slate-900 dark:text-white font-medium">{{ formatCurrency(trade.exit_price, trade.portfolio?.currency) }}</div>
              <div class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 line-through decoration-slate-300 dark:decoration-slate-700">
                {{ formatCurrency(trade.entry_price, trade.portfolio?.currency) }}
              </div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-right">
              <span
                class="inline-flex px-3 py-1.5 rounded-lg text-sm font-bold border"
                :class="[
                  trade.profit_loss > 0 ? 'bg-emerald-50/50 dark:bg-emerald-900/20 border-emerald-100 dark:border-emerald-800/50 text-emerald-600 dark:text-emerald-400' : '',
                  trade.profit_loss < 0 ? 'bg-rose-50/50 dark:bg-rose-900/20 border-rose-100 dark:border-rose-800/50 text-rose-600 dark:text-rose-400' : '',
                  !trade.profit_loss ? 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400' : ''
                ]"
              >
                {{ formatPnl(trade.profit_loss, trade.portfolio?.currency) }}
              </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-right">
              <Link
                v-if="trade.needs_review"
                :href="route('journal.create', { trade_id: trade.id })"
                class="inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-widest text-amber-700 hover:border-amber-300 hover:bg-amber-100 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300"
              >
                <FilePenLine class="h-3.5 w-3.5" />
                Review Now
              </Link>
              <span
                v-else
                class="inline-flex rounded-lg border border-emerald-100 bg-emerald-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-widest text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300"
              >
                Reviewed
              </span>
            </td>
          </template>
        </Table>
      </Deferred>
    </div>
  </AuthenticatedLayout>
</template>
