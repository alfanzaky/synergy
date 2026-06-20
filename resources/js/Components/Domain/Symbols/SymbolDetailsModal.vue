<script setup>
import Modal from '@/Components/Common/Modal.vue';
import { useFormatter } from '@/Composables/useFormatter';
import {
    AlertTriangle,
    Braces,
    Check,
    CheckCircle2,
    CircleDashed,
    Clipboard,
    Coins,
    Database,
    Gauge,
    Server,
    Timer,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    selectedSymbol: {
        type: Object,
        default: null,
    },
    selectedSpec: {
        type: Object,
        default: null,
    },
    rawPayloadJson: {
        type: String,
        default: null,
    },
    copiedPayload: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'copy-raw-payload']);

const { formatDateTime } = useFormatter();

const displayValue = (value, fallback = '-') => (value === null || value === undefined || value === '' ? fallback : value);

const statusClass = (status) => ({
    synced: 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300',
    missing: 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300',
    stale: 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300',
}[status] || 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300');

const statusIcon = (status) => {
    if (status === 'synced') return CheckCircle2;
    if (status === 'missing') return AlertTriangle;
    return CircleDashed;
};
</script>

<template>
    <Modal
        :show="selectedSymbol !== null"
        max-width="6xl"
        @close="emit('close')"
    >
        <div v-if="selectedSymbol" class="flex max-h-[88vh] flex-col overflow-hidden bg-white dark:bg-slate-950">
            <div class="shrink-0 border-b border-slate-200 bg-slate-50/80 px-6 py-5 dark:border-slate-800 dark:bg-slate-900/60">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-black uppercase tracking-widest"
                                :class="statusClass(selectedSymbol.status)"
                            >
                                <component :is="statusIcon(selectedSymbol.status)" class="h-3.5 w-3.5" />
                                {{ selectedSymbol.status_label }}
                            </span>
                            <span class="inline-flex rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-black uppercase tracking-widest text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                                {{ selectedSymbol.is_used_in_trades ? 'Used in trades' : 'No trades yet' }}
                            </span>
                        </div>

                        <h2 class="mt-3 break-all font-mono text-2xl font-black tracking-tight text-slate-950 dark:text-white sm:text-3xl">
                            {{ selectedSymbol.symbol }}
                        </h2>
                        <p class="mt-2 text-sm font-semibold leading-6 text-slate-500 dark:text-slate-400">
                            Canonical {{ selectedSymbol.canonical_symbol || '-' }} · {{ selectedSymbol.trade_count }} trade{{ selectedSymbol.trade_count === 1 ? '' : 's' }} · Source audit from broker specs.
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <button
                            type="button"
                            :disabled="!rawPayloadJson"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-black uppercase tracking-widest text-slate-700 transition hover:border-slate-300 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                            @click="emit('copy-raw-payload')"
                        >
                            <Check v-if="copiedPayload" class="h-4 w-4 text-emerald-500" />
                            <Clipboard v-else class="h-4 w-4" />
                            {{ copiedPayload ? 'Raw copied' : 'Copy raw JSON' }}
                        </button>

                        <button
                            type="button"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800"
                            @click="emit('close')"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>

            <div class="overflow-y-auto px-6 py-6">
                <div v-if="!selectedSpec" class="rounded-3xl border border-rose-200 bg-rose-50 p-6 dark:border-rose-500/20 dark:bg-rose-500/10">
                    <div class="flex gap-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white text-rose-600 shadow-sm dark:bg-rose-500/10 dark:text-rose-300">
                            <AlertTriangle class="h-5 w-5" />
                        </div>
                        <div>
                            <p class="text-sm font-black text-rose-800 dark:text-rose-200">
                                No broker contract specs are stored for this symbol yet.
                            </p>
                            <p class="mt-2 text-sm font-semibold leading-6 text-rose-700/80 dark:text-rose-200/70">
                                Keep UltraSync EA running. Ultrader will request this symbol from MT5 when it appears in trades.
                            </p>
                        </div>
                    </div>
                </div>

                <div v-else class="space-y-5">
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900/70">
                            <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                <Database class="h-3.5 w-3.5" /> Contract size
                            </div>
                            <p class="mt-3 font-mono text-xl font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.contract_size) }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900/70">
                            <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                <Gauge class="h-3.5 w-3.5" /> Tick value
                            </div>
                            <p class="mt-3 font-mono text-xl font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.tick_value) }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900/70">
                            <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                <Timer class="h-3.5 w-3.5" /> Volume step
                            </div>
                            <p class="mt-3 font-mono text-xl font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.volume_step) }}</p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900/70">
                            <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                <Coins class="h-3.5 w-3.5" /> Quote currency
                            </div>
                            <p class="mt-3 font-mono text-xl font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.quote_currency) }}</p>
                        </div>
                    </div>

                    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_420px]">
                        <div class="space-y-5">
                            <div class="grid gap-5 lg:grid-cols-2">
                                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/70">
                                    <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                        <Server class="h-4 w-4" /> Broker identity
                                    </div>
                                    <dl class="mt-4 space-y-3 text-sm">
                                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                                            <dt class="font-semibold text-slate-500">Original symbol</dt>
                                            <dd class="break-all text-right font-mono font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.symbol_original) }}</dd>
                                        </div>
                                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                                            <dt class="font-semibold text-slate-500">Broker server</dt>
                                            <dd class="text-right font-semibold text-slate-700 dark:text-slate-300">{{ displayValue(selectedSpec.broker_server) }}</dd>
                                        </div>
                                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                                            <dt class="font-semibold text-slate-500">Source</dt>
                                            <dd class="text-right font-semibold uppercase text-slate-700 dark:text-slate-300">{{ displayValue(selectedSpec.source) }}</dd>
                                        </div>
                                        <div class="flex justify-between gap-4">
                                            <dt class="font-semibold text-slate-500">Calc mode</dt>
                                            <dd class="text-right font-mono font-semibold text-slate-700 dark:text-slate-300">{{ displayValue(selectedSpec.trade_calc_mode) }}</dd>
                                        </div>
                                    </dl>
                                </section>

                                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/70">
                                    <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                        <Gauge class="h-4 w-4" /> Price mechanics
                                    </div>
                                    <dl class="mt-4 space-y-3 text-sm">
                                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                                            <dt class="font-semibold text-slate-500">Point</dt>
                                            <dd class="font-mono font-semibold text-slate-700 dark:text-slate-300">{{ displayValue(selectedSpec.point) }}</dd>
                                        </div>
                                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                                            <dt class="font-semibold text-slate-500">Digits</dt>
                                            <dd class="font-mono font-semibold text-slate-700 dark:text-slate-300">{{ displayValue(selectedSpec.digits) }}</dd>
                                        </div>
                                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                                            <dt class="font-semibold text-slate-500">Tick size</dt>
                                            <dd class="font-mono font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.tick_size) }}</dd>
                                        </div>
                                        <div class="flex justify-between gap-4">
                                            <dt class="font-semibold text-slate-500">Tick value</dt>
                                            <dd class="font-mono font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.tick_value) }}</dd>
                                        </div>
                                    </dl>
                                </section>
                            </div>

                            <div class="grid gap-5 lg:grid-cols-2">
                                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/70">
                                    <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                        <Database class="h-4 w-4" /> Volume limits
                                    </div>
                                    <div class="mt-4 grid grid-cols-3 gap-3 text-sm">
                                        <div class="rounded-2xl bg-slate-50 p-3 dark:bg-slate-950/60">
                                            <p class="font-semibold text-slate-500">Min</p>
                                            <p class="mt-1 font-mono font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.volume_min) }}</p>
                                        </div>
                                        <div class="rounded-2xl bg-slate-50 p-3 dark:bg-slate-950/60">
                                            <p class="font-semibold text-slate-500">Max</p>
                                            <p class="mt-1 font-mono font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.volume_max) }}</p>
                                        </div>
                                        <div class="rounded-2xl bg-slate-50 p-3 dark:bg-slate-950/60">
                                            <p class="font-semibold text-slate-500">Step</p>
                                            <p class="mt-1 font-mono font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.volume_step) }}</p>
                                        </div>
                                    </div>
                                </section>

                                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/70">
                                    <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                        <Coins class="h-4 w-4" /> Currencies
                                    </div>
                                    <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                                        <div class="rounded-2xl bg-slate-50 p-3 dark:bg-slate-950/60">
                                            <p class="font-semibold text-slate-500">Base</p>
                                            <p class="mt-1 font-mono font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.base_currency) }}</p>
                                        </div>
                                        <div class="rounded-2xl bg-slate-50 p-3 dark:bg-slate-950/60">
                                            <p class="font-semibold text-slate-500">Quote</p>
                                            <p class="mt-1 font-mono font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.quote_currency) }}</p>
                                        </div>
                                        <div class="rounded-2xl bg-slate-50 p-3 dark:bg-slate-950/60">
                                            <p class="font-semibold text-slate-500">Profit</p>
                                            <p class="mt-1 font-mono font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.profit_currency) }}</p>
                                        </div>
                                        <div class="rounded-2xl bg-slate-50 p-3 dark:bg-slate-950/60">
                                            <p class="font-semibold text-slate-500">Margin</p>
                                            <p class="mt-1 font-mono font-black text-slate-950 dark:text-white">{{ displayValue(selectedSpec.margin_currency) }}</p>
                                        </div>
                                    </div>
                                </section>
                            </div>

                            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/70">
                                <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                    <Timer class="h-4 w-4" /> Sync timeline
                                </div>
                                <dl class="mt-4 grid gap-3 text-sm md:grid-cols-2">
                                    <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-950/60">
                                        <dt class="font-semibold text-slate-500">Last synced</dt>
                                        <dd class="mt-1 font-semibold text-slate-800 dark:text-slate-200">{{ selectedSymbol.last_synced_at ? formatDateTime(selectedSymbol.last_synced_at) : 'Never' }}</dd>
                                    </div>
                                    <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-950/60">
                                        <dt class="font-semibold text-slate-500">Last trade</dt>
                                        <dd class="mt-1 font-semibold text-slate-800 dark:text-slate-200">{{ selectedSymbol.last_trade_at ? formatDateTime(selectedSymbol.last_trade_at) : 'No trades yet' }}</dd>
                                    </div>
                                </dl>
                            </section>
                        </div>

                        <section class="rounded-3xl border border-slate-200 bg-slate-950 shadow-sm dark:border-slate-800">
                            <div class="flex items-start justify-between gap-3 border-b border-white/10 p-5">
                                <div>
                                    <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-slate-400">
                                        <Braces class="h-4 w-4" /> Raw MT5 payload
                                    </div>
                                    <p class="mt-2 text-xs font-semibold leading-5 text-slate-400">
                                        Exact broker data stored for audit. The copy button copies this JSON, not the symbol name.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    :disabled="!rawPayloadJson"
                                    class="inline-flex h-9 shrink-0 items-center justify-center gap-2 rounded-xl border border-white/10 bg-white/10 px-3 text-[10px] font-black uppercase tracking-widest text-slate-100 transition hover:bg-white/15 disabled:cursor-not-allowed disabled:opacity-40"
                                    @click="emit('copy-raw-payload')"
                                >
                                    <Check v-if="copiedPayload" class="h-3.5 w-3.5 text-emerald-300" />
                                    <Clipboard v-else class="h-3.5 w-3.5" />
                                    {{ copiedPayload ? 'Copied' : 'Copy' }}
                                </button>
                            </div>
                            <pre class="max-h-[520px] overflow-auto p-5 text-xs font-semibold leading-5 text-slate-100"><code>{{ rawPayloadJson || 'No raw payload stored for this symbol.' }}</code></pre>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </Modal>
</template>
