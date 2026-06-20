<script setup>
import Table from '@/Components/Common/Table.vue';
import { useFormatter } from '@/Composables/useFormatter';
import { AlertTriangle, CheckCircle2, CircleDashed, Search } from 'lucide-vue-next';

const props = defineProps({
    portfolio: {
        type: Object,
        required: true,
    },
    symbols: {
        type: Array,
        default: () => [],
    },
    symbolsPayload: {
        type: [Object, Array],
        default: () => ({ data: [], meta: null }),
    },
    pagination: {
        type: Object,
        default: () => ({}),
    },
});

const emit = defineEmits(['open']);

const { formatDateTime } = useFormatter();

const statusClass = (status) => ({
    synced: 'border-emerald-100 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300',
    missing: 'border-rose-100 bg-rose-50 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300',
    stale: 'border-amber-100 bg-amber-50 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300',
}[status] || 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300');

const statusIcon = (status) => {
    if (status === 'synced') return CheckCircle2;
    if (status === 'missing') return AlertTriangle;
    return CircleDashed;
};
</script>

<template>
    <Table
        title="Symbol Inventory"
        :data-query="symbolsPayload"
        empty-title="No broker symbol specs found"
        empty-message="Adjust filters or run MT5 sync with the latest UltraSync EA. Broker symbols will appear here after MT5 sends contract specs."
    >
        <template #table-actions>
            <div class="text-right text-xs font-semibold text-slate-500 dark:text-slate-400">
                <span class="block">{{ portfolio.name }}</span>
                <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">
                    Showing {{ symbols.length }} of {{ pagination.total || symbols.length }} symbols
                </span>
            </div>
        </template>

        <template #header>
            <th class="px-6 py-4 font-semibold">Symbol</th>
            <th class="px-6 py-4 font-semibold">Status</th>
            <th class="px-6 py-4 text-right font-semibold">Trades</th>
            <th class="px-6 py-4 font-semibold">Contract</th>
            <th class="px-6 py-4 font-semibold">Tick</th>
            <th class="px-6 py-4 font-semibold">Volume</th>
            <th class="px-6 py-4 font-semibold">Last synced</th>
            <th class="px-6 py-4 text-right font-semibold">Detail</th>
        </template>

        <template #row="{ item: symbol }">
            <td class="whitespace-nowrap px-6 py-4">
                <p class="font-mono text-sm font-black text-slate-950 dark:text-white">{{ symbol.symbol }}</p>
                <p class="mt-1 text-[10px] font-semibold uppercase tracking-widest text-slate-400">
                    {{ symbol.canonical_symbol }}
                </p>
                <p
                    v-if="!symbol.is_used_in_trades"
                    class="mt-1 text-[10px] font-bold uppercase tracking-widest text-slate-300 dark:text-slate-600"
                >
                    No trades yet
                </p>
            </td>

            <td class="whitespace-nowrap px-6 py-4">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-black uppercase tracking-widest"
                    :class="statusClass(symbol.status)"
                >
                    <component :is="statusIcon(symbol.status)" class="h-3.5 w-3.5" />
                    {{ symbol.status_label }}
                </span>
            </td>

            <td class="whitespace-nowrap px-6 py-4 text-right font-mono text-sm font-black text-slate-950 dark:text-white">
                {{ symbol.trade_count }}
            </td>

            <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-slate-600 dark:text-slate-300">
                <template v-if="symbol.spec">
                    {{ symbol.spec.contract_size ?? '-' }}
                    <span class="block text-[10px] font-bold uppercase tracking-widest text-slate-400">digits {{ symbol.spec.digits ?? '-' }}</span>
                </template>
                <span v-else class="text-slate-400">Missing</span>
            </td>

            <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-slate-600 dark:text-slate-300">
                <template v-if="symbol.spec">
                    size {{ symbol.spec.tick_size ?? '-' }}
                    <span class="block text-[10px] font-bold uppercase tracking-widest text-slate-400">value {{ symbol.spec.tick_value ?? '-' }}</span>
                </template>
                <span v-else class="text-slate-400">Missing</span>
            </td>

            <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-slate-600 dark:text-slate-300">
                <template v-if="symbol.spec">
                    {{ symbol.spec.volume_min ?? '-' }} → {{ symbol.spec.volume_max ?? '-' }}
                    <span class="block text-[10px] font-bold uppercase tracking-widest text-slate-400">step {{ symbol.spec.volume_step ?? '-' }}</span>
                </template>
                <span v-else class="text-slate-400">Missing</span>
            </td>

            <td class="whitespace-nowrap px-6 py-4 text-sm font-semibold text-slate-500 dark:text-slate-400">
                {{ symbol.last_synced_at ? formatDateTime(symbol.last_synced_at) : 'Never' }}
            </td>

            <td class="whitespace-nowrap px-6 py-4 text-right">
                <button
                    type="button"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:hover:border-indigo-500/30 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300"
                    :aria-label="`View details for ${symbol.symbol}`"
                    :title="`View details for ${symbol.symbol}`"
                    @click="emit('open', symbol)"
                >
                    <Search class="h-4 w-4" :stroke-width="2.5" />
                </button>
            </td>
        </template>
    </Table>
</template>
