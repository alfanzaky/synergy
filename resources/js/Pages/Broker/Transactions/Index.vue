<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Deferred } from '@inertiajs/vue3';
import { computed } from 'vue';
import StatCard from '@/Components/Common/StatCard.vue';
import Table from '@/Components/Common/Table.vue';
import FilterBar from '@/Components/Shared/FilterBar.vue';
import { useFormatter } from '@/Composables/useFormatter';
import { useTradingUI } from '@/Composables/useTradingUI';
import { ArrowLeftRight } from 'lucide-vue-next';

const props = defineProps({
    transactions: { type: Object, default: () => ({ data: [], meta: {} }) },
    summary:      { type: Object, default: () => ({}) },
    filters:      { type: Object, default: () => ({}) },
});

const { formatCurrency, formatDateTime } = useFormatter();
const { getTrendClass, getAmountSign } = useTradingUI();

const transactionFilterFields = [
    {
        key: 'search',
        label: 'Search',
        type: 'text',
        placeholder: 'Comment or ticket',
    },
    {
        key: 'type',
        label: 'Type',
        type: 'select',
        options: [
            { value: '', label: 'All types' },
            { value: 'deposit', label: 'Deposit' },
            { value: 'withdrawal', label: 'Withdrawal' },
        ],
    },
];

const currency = computed(() => props.summary?.currency ?? 'USD');
</script>

<template>
    <Head title="Broker Transactions" />

    <AuthenticatedLayout>
        <!-- Standardized Header (Matching Dashboard) -->
        <div class="sticky -top-6 z-30 bg-white/70 dark:bg-slate-950/70 backdrop-blur-xl -mx-6 -mt-6 mb-8 px-4 sm:px-6 h-[72px] shadow-[0_1px_3px_rgba(0,0,0,0.05)] border-b border-gray-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center shadow-lg shadow-indigo-100 dark:shadow-indigo-900/50">
                    <ArrowLeftRight class="w-5 h-5 text-white" :stroke-width="2.5" />
                </div>
                <div>
                    <h1 class="text-sm font-bold text-gray-900 dark:text-white leading-none">Transactions</h1>
                    <p class="text-[10px] text-gray-400 dark:text-slate-500 font-bold mt-1.5 leading-none uppercase tracking-widest">MT5 Sync History</p>
                </div>
            </div>
            
            <div class="flex items-center gap-3">
                <!-- Config-driven Filter Component -->
                <FilterBar 
                    :fields="transactionFilterFields"
                    :initialFilters="filters"
                    routeName="transactions.index"
                />

                <div class="h-6 w-px bg-gray-200 dark:bg-slate-800 mx-1 hidden sm:block"></div>

                <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 bg-gray-50 dark:bg-slate-900 rounded-xl border border-gray-100 dark:border-slate-800">
                    <div class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></div>
                    <span class="text-[10px] font-bold text-gray-500 dark:text-slate-400 uppercase tracking-widest">Live</span>
                </div>
            </div>
        </div>

        <!-- Summary Cards (Standardized with StatCard) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 lg:gap-6 mb-8 items-stretch">
            <StatCard
                title="Total Deposits"
                :value="formatCurrency(summary?.total_deposits ?? 0, currency)"
                valueClass="text-emerald-600 dark:text-emerald-400"
                subValue="All Time History"
                subValueClass="bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400"
            />
            <StatCard
                title="Total Withdrawals"
                :value="formatCurrency(summary?.total_withdrawals ?? 0, currency)"
                valueClass="text-rose-600 dark:text-rose-400"
                subValue="Locked Funds Out"
                subValueClass="bg-rose-50 dark:bg-rose-900/30 text-rose-700 dark:text-rose-400"
            />
            <StatCard
                title="Net Cash Flow"
                :value="formatCurrency(summary?.net ?? 0, currency)"
                :valueClass="(summary?.net ?? 0) >= 0 ? 'text-indigo-600 dark:text-indigo-400' : 'text-rose-600 dark:text-rose-400'"
                subValue="Current Liquidity"
                subValueClass="bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400"
            />
        </div>

        <!-- Table Component Integration -->
        <Deferred data="transactions">
            <template #fallback>
                <div class="bg-white rounded-2xl border border-gray-100 p-8 space-y-4 animate-pulse">
                    <div v-for="i in 5" :key="i" class="h-12 bg-gray-50 rounded-xl"></div>
                </div>
            </template>
            
            <Table 
                title="Transaction History"
                :dataQuery="transactions"
                emptyTitle="No transactions found"
                emptyMessage="Your MT5 transfers will appear here automatically."
            >
                <template #header>
                    <th class="px-6 py-4 font-bold text-[11px] uppercase tracking-widest text-gray-400">Date & Time</th>
                    <th class="px-6 py-4 font-bold text-[11px] uppercase tracking-widest text-gray-400">Type</th>
                    <th class="px-6 py-4 font-bold text-right text-[11px] uppercase tracking-widest text-gray-400">Amount</th>
                    <th class="px-6 py-4 font-bold text-[11px] uppercase tracking-widest text-gray-400">Description</th>
                    <th class="px-6 py-4 font-bold hidden md:table-cell text-[11px] uppercase tracking-widest text-gray-400">Ticket</th>
                </template>

                <template #row="{ item: tx }">
                    <td class="px-6 py-4 text-gray-900 font-bold whitespace-nowrap antialiased">
                        {{ formatDateTime(tx.transacted_at) }}
                    </td>
                    <td class="px-6 py-4">
                        <span
                            class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest border"
                            :class="getTrendClass(tx.type, 'badge')"
                        >
                            {{ tx.type }}
                        </span>
                    </td>
                    <td class="px-6 py-4 text-right font-black whitespace-nowrap text-base antialiased tracking-tight" :class="getTrendClass(tx.type, 'text')">
                        {{ getAmountSign(tx.type) }}{{ formatCurrency(tx.amount, currency) }}
                    </td>
                    <td class="px-6 py-4 text-gray-500 font-medium max-w-[240px] truncate antialiased">
                        {{ tx.comment || '-' }}
                    </td>
                    <td class="px-6 py-4 text-gray-300 font-mono text-[10px] hidden md:table-cell">
                        #{{ tx.external_id }}
                    </td>
                </template>
            </Table>
        </Deferred>
    </AuthenticatedLayout>
</template>
