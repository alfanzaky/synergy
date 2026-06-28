<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import FilterBar from '@/Components/Shared/FilterBar.vue';
import Table from '@/Components/Common/Table.vue';
import { useFormatter } from '@/Composables/useFormatter';
import { Landmark } from 'lucide-vue-next';

const props = defineProps({
    entries: { type: Object, default: () => ({ data: [], links: [] }) },
    filters: { type: Object, default: () => ({}) },
    portfolios: { type: Array, default: () => [] },
});

const { formatCurrency, formatDateTime } = useFormatter();

const fields = [
    {
        key: 'portfolio_id',
        label: 'Portfolio',
        type: 'select',
        options: [
            { value: '', label: 'All portfolios' },
            ...props.portfolios.map((portfolio) => ({ value: portfolio.id, label: portfolio.name })),
        ],
    },
    {
        key: 'source',
        label: 'Source',
        type: 'select',
        options: [
            { value: '', label: 'All sources' },
            { value: 'manual', label: 'Manual' },
            { value: 'manual_reversal', label: 'Manual reversal' },
            { value: 'mt5', label: 'MT5' },
            { value: 'override', label: 'Override' },
            { value: 'fallback', label: 'Fallback' },
            { value: 'heal', label: 'Heal' },
        ],
    },
];

const sourceClass = (source) => ({
    mt5: 'bg-indigo-50 text-indigo-700 border-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-300 dark:border-indigo-500/20',
    manual: 'bg-emerald-50 text-emerald-700 border-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/20',
    manual_reversal: 'bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
    override: 'bg-amber-50 text-amber-700 border-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/20',
    fallback: 'bg-rose-50 text-rose-700 border-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:border-rose-500/20',
    heal: 'bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
}[source] || 'bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700');

const sourceLabel = (source) => ({
    mt5: 'MT5',
    manual: 'Manual',
    manual_reversal: 'Manual reversal',
    override: 'Override',
    fallback: 'Fallback',
    heal: 'Heal',
}[source] || source);
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Balance Ledger" />
        <template #header>
            <div class="sticky top-0 z-30 bg-white/70 dark:bg-slate-950/70 backdrop-blur-xl mb-0 px-4 sm:px-6 h-[72px] border-b border-gray-100 dark:border-slate-800 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-600 flex items-center justify-center shadow-lg shadow-emerald-100 dark:shadow-emerald-950/40">
                        <Landmark class="w-5 h-5 text-white" :stroke-width="2.5" />
                    </div>
                    <div>
                        <h1 class="text-sm font-bold text-gray-900 dark:text-white leading-none">Balance Ledger</h1>
                        <p class="text-2xs text-gray-400 dark:text-slate-500 font-bold mt-1.5 leading-none uppercase tracking-widest">Every portfolio balance mutation</p>
                    </div>
                </div>

                <FilterBar :fields="fields" :initialFilters="filters" routeName="balance-ledger.index" />
            </div>
        </template>
        <div class="space-y-6">

            <Table
                title="Balance Changes"
                :dataQuery="entries"
                emptyTitle="No balance mutations yet"
                emptyMessage="Closed manual trades, MT5 balance syncs, and corrections will appear here."
            >
                <template #header>
                    <th class="px-6 py-4 font-semibold">Date & Time</th>
                    <th class="px-6 py-4 font-semibold">Portfolio</th>
                    <th class="px-6 py-4 font-semibold">Trade</th>
                    <th class="px-6 py-4 font-semibold">Source</th>
                    <th class="px-6 py-4 font-semibold text-right">Delta</th>
                    <th class="px-6 py-4 font-semibold text-right">Balance</th>
                    <th class="px-6 py-4 font-semibold">Note</th>
                </template>

                <template #row="{ item }">
                    <td class="px-6 py-4 whitespace-nowrap font-semibold text-slate-700 dark:text-slate-300">
                        {{ formatDateTime(item.occurred_at) }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <Link
                            v-if="item.portfolio"
                            :href="route('portfolios.show', item.portfolio.id)"
                            class="font-bold text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-300"
                        >
                            {{ item.portfolio.name }}
                        </Link>
                        <span v-else>—</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <Link
                            v-if="item.trade"
                            :href="route('journal.create', { trade_id: item.trade.id })"
                            class="inline-flex items-center rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-black uppercase tracking-widest text-slate-700 hover:border-indigo-200 hover:text-indigo-600 dark:border-slate-700 dark:text-slate-300"
                        >
                            {{ item.trade.symbol }}
                        </Link>
                        <span v-else class="text-slate-400">—</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="inline-flex rounded-full border px-2.5 py-1 text-2xs font-black uppercase tracking-widest" :class="sourceClass(item.source)">
                            {{ sourceLabel(item.source) }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-right whitespace-nowrap font-black" :class="item.delta >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">
                        {{ item.delta >= 0 ? '+' : '' }}{{ formatCurrency(item.delta, item.portfolio?.currency || 'USD') }}
                    </td>
                    <td class="px-6 py-4 text-right whitespace-nowrap">
                        <div class="font-mono text-xs text-slate-400">
                            {{ item.balance_before === null ? '—' : formatCurrency(item.balance_before, item.portfolio?.currency || 'USD') }}
                        </div>
                        <div class="font-bold text-slate-900 dark:text-white">
                            {{ item.balance_after === null ? '—' : formatCurrency(item.balance_after, item.portfolio?.currency || 'USD') }}
                        </div>
                    </td>
                    <td class="px-6 py-4 max-w-[320px]">
                        <div class="text-sm font-medium text-slate-600 dark:text-slate-300">{{ item.note || '—' }}</div>
                        <div v-if="item.warning" class="mt-1 text-xs font-semibold text-amber-600 dark:text-amber-300">{{ item.warning }}</div>
                    </td>
                </template>
            </Table>
        </div>
    </AuthenticatedLayout>
</template>
