<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { AlertTriangle, Clock3, Copy, RadioTower, ShieldCheck } from 'lucide-vue-next';
import { useFormatter } from '@/Composables/useFormatter';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    portfolio: { type: Object, default: null },
    portfolios: { type: Array, default: () => [] },
    diagnostics: { type: Object, default: null },
    filters: { type: Object, default: () => ({}) },
});

const { formatDateTime } = useFormatter();
const toast = useToast();

const selectedPortfolioId = computed({
    get: () => props.filters?.portfolio_id || props.portfolio?.id || '',
    set: (value) => router.get(route('sync.diagnostics'), { portfolio_id: value }, { preserveState: false }),
});

const brokerTimeObservation = computed(() => props.diagnostics?.broker_time_observation || {
    available: false,
    status: 'unknown',
    message: 'No broker server time observation has been received from MT5 yet.',
    recent_observations: [],
});

const recentBrokerTimeObservations = computed(() => {
    return Array.isArray(brokerTimeObservation.value.recent_observations)
        ? brokerTimeObservation.value.recent_observations
        : [];
});

const copyValue = async (value) => {
    if (!value) return;
    await navigator.clipboard.writeText(value);
    toast.success('Copied to clipboard');
};

const statusClass = (status) => status === 'connected'
    ? 'bg-emerald-50 text-emerald-700 border-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/20'
    : status === 'error'
        ? 'bg-rose-50 text-rose-700 border-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:border-rose-500/20'
        : 'bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700';

const brokerTimeStatusClass = (status) => ({
    matched: 'border-emerald-100 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300',
    mismatched: 'border-rose-100 bg-rose-50 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300',
    unknown: 'border-amber-100 bg-amber-50 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300',
}[status] || 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300');
</script>

<template>
    <AuthenticatedLayout>
        <Head title="MT5 Diagnostics" />
        <template #header>
            <div class="sticky top-0 z-30 bg-white/70 dark:bg-slate-950/70 backdrop-blur-xl mb-0 px-4 sm:px-6 h-[72px] border-b border-gray-100 dark:border-slate-800 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center shadow-lg shadow-indigo-100 dark:shadow-indigo-950/40">
                        <RadioTower class="w-5 h-5 text-white" :stroke-width="2.5" />
                    </div>
                    <div>
                        <h1 class="text-sm font-bold text-gray-900 dark:text-white leading-none">MT5 Diagnostics</h1>
                        <p class="text-2xs text-gray-400 dark:text-slate-500 font-bold mt-1.5 leading-none uppercase tracking-widest">Connection health and webhook setup</p>
                    </div>
                </div>

                <select v-model="selectedPortfolioId" class="h-10 rounded-xl border-0 bg-gray-50 px-4 text-xs font-bold text-slate-700 ring-1 ring-gray-100 dark:bg-slate-900 dark:text-slate-200 dark:ring-slate-800">
                    <option v-for="item in portfolios" :key="item.id" :value="item.id">{{ item.name }}</option>
                </select>
            </div>
        </template>
        <div class="space-y-6">

            <div v-if="!portfolio" class="rounded-3xl border border-dashed border-gray-200 bg-white p-10 text-center dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm font-bold text-slate-700 dark:text-slate-300">Create a portfolio before configuring MT5 sync.</p>
            </div>

            <div v-else class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <div class="xl:col-span-2 rounded-3xl border border-gray-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ portfolio.name }}</h2>
                            <p class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400">Last known MT5 state for this portfolio.</p>
                        </div>
                        <span class="rounded-full border px-3 py-1 text-2xs font-black uppercase tracking-widest" :class="statusClass(diagnostics.connection_status)">
                            {{ diagnostics.connection_status }}
                        </span>
                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-3 md:grid-cols-2">
                        <div class="rounded-2xl bg-gray-50 p-4 dark:bg-slate-950">
                            <p class="text-2xs font-black uppercase tracking-widest text-slate-400">Last Payload</p>
                            <p class="mt-2 text-sm font-bold text-slate-900 dark:text-white">{{ diagnostics.last_payload_received_at ? formatDateTime(diagnostics.last_payload_received_at) : 'No payload yet' }}</p>
                            <p class="mt-1 text-xs text-slate-500">Type {{ diagnostics.last_payload_event_type || '—' }} · Seq {{ diagnostics.last_payload_sequence ?? '—' }}</p>
                        </div>
                        <div class="rounded-2xl bg-gray-50 p-4 dark:bg-slate-950">
                            <p class="text-2xs font-black uppercase tracking-widest text-slate-400">Processed Sync</p>
                            <p class="mt-2 text-sm font-bold text-slate-900 dark:text-white">{{ diagnostics.last_sync_processed_at ? formatDateTime(diagnostics.last_sync_processed_at) : 'Not processed yet' }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ diagnostics.latest_payload_cached ? 'Latest payload is still queued/cached' : 'No cached payload waiting' }}</p>
                        </div>
                        <div class="rounded-2xl bg-gray-50 p-4 dark:bg-slate-950">
                            <p class="text-2xs font-black uppercase tracking-widest text-slate-400">Queue</p>
                            <p class="mt-2 text-sm font-bold text-slate-900 dark:text-white">{{ diagnostics.queue.available ? `${diagnostics.queue.pending_jobs} pending jobs` : 'Queue table unavailable' }}</p>
                            <p class="mt-1 text-xs text-slate-500">Failed jobs {{ diagnostics.queue.failed_jobs ?? '—' }}</p>
                        </div>
                        <div class="rounded-2xl bg-gray-50 p-4 dark:bg-slate-950">
                            <p class="text-2xs font-black uppercase tracking-widest text-slate-400">Account Match</p>
                            <p class="mt-2 text-sm font-bold capitalize" :class="diagnostics.account.status === 'mismatched' ? 'text-rose-600 dark:text-rose-300' : 'text-slate-900 dark:text-white'">{{ diagnostics.account.status }}</p>
                            <p class="mt-1 text-xs text-slate-500">Expected {{ diagnostics.account.expected || '—' }} · Received {{ diagnostics.account.received || '—' }}</p>
                        </div>
                    </div>

                    <div
                        class="mt-5 rounded-2xl border p-4"
                        :class="brokerTimeStatusClass(brokerTimeObservation.status)"
                    >
                        <div class="flex items-start gap-3">
                            <Clock3 class="mt-0.5 h-5 w-5 shrink-0" />
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-black">Broker Time Observation</p>
                                    <span class="rounded-full border border-current/20 px-2.5 py-0.5 text-2xs font-black uppercase tracking-widest">
                                        {{ brokerTimeObservation.status }}
                                    </span>
                                </div>

                                <p class="mt-2 text-sm font-semibold opacity-90">
                                    {{ brokerTimeObservation.message }}
                                </p>

                                <div v-if="brokerTimeObservation.available" class="mt-3 grid gap-2 text-xs font-semibold md:grid-cols-2">
                                    <p>Observed: {{ brokerTimeObservation.observed_offset_label }}</p>
                                    <p>Expected: {{ brokerTimeObservation.expected_offset_label }}</p>
                                    <p>Profile: {{ brokerTimeObservation.portfolio_timezone_label }}</p>
                                    <p>Observed at: {{ formatDateTime(brokerTimeObservation.observed_at_utc) }}</p>
                                    <p v-if="brokerTimeObservation.broker_server" class="md:col-span-2">Server: {{ brokerTimeObservation.broker_server }}</p>
                                </div>

                                <div
                                    v-if="brokerTimeObservation.available && recentBrokerTimeObservations.length > 1"
                                    class="mt-4 rounded-xl border border-current/10 bg-white/60 p-3 dark:bg-slate-950/30"
                                >
                                    <p class="text-2xs font-black uppercase tracking-widest opacity-70">
                                        Recent observations
                                    </p>

                                    <div class="mt-3 divide-y divide-current/10">
                                        <div
                                            v-for="observation in recentBrokerTimeObservations"
                                            :key="`${observation.observed_at_utc}-${observation.event_type}-${observation.observed_offset_minutes}`"
                                            class="grid gap-2 py-3 text-xs font-semibold md:grid-cols-[minmax(0,1.3fr)_110px_110px_90px] md:items-center"
                                        >
                                            <div class="min-w-0">
                                                <p class="truncate font-black">
                                                    {{ observation.broker_server || 'Unknown server' }}
                                                </p>
                                                <p class="mt-0.5 opacity-70">
                                                    {{ formatDateTime(observation.observed_at_utc) }} · {{ observation.event_type || 'payload' }}
                                                </p>
                                            </div>

                                            <p>
                                                Observed {{ observation.observed_offset_label }}
                                            </p>

                                            <p>
                                                Expected {{ observation.expected_offset_label }}
                                            </p>

                                            <span class="w-fit rounded-full border border-current/20 px-2 py-0.5 text-2xs font-black uppercase tracking-widest">
                                                {{ observation.status }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div v-else-if="!brokerTimeObservation.available" class="mt-3 flex items-start gap-2 text-xs font-semibold opacity-90">
                                    <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
                                    <p>Update and run the latest UltraSync EA package to send broker server time metadata.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="diagnostics.last_error" class="mt-5 rounded-2xl border border-rose-100 bg-rose-50 p-4 text-sm font-semibold text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                        {{ diagnostics.last_error }}
                    </div>
                </div>

                <div class="rounded-3xl border border-gray-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center gap-2">
                        <ShieldCheck class="h-5 w-5 text-emerald-500" />
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">EA Webhook Config</h3>
                    </div>

                    <div class="mt-5 space-y-4">
                        <div>
                            <p class="text-2xs font-black uppercase tracking-widest text-slate-400">Webhook URL</p>
                            <button type="button" @click="copyValue(diagnostics.webhook_url)" class="mt-2 flex w-full items-center justify-between rounded-xl bg-gray-50 px-3 py-3 text-left text-xs font-mono text-slate-700 dark:bg-slate-950 dark:text-slate-300">
                                <span class="truncate">{{ diagnostics.webhook_url }}</span>
                                <Copy class="h-4 w-4 text-slate-400" />
                            </button>
                        </div>
                        <div>
                            <p class="text-2xs font-black uppercase tracking-widest text-slate-400">Token</p>
                            <div class="mt-2 rounded-xl bg-gray-50 px-3 py-3 text-xs font-mono text-slate-700 dark:bg-slate-950 dark:text-slate-300">
                                {{ diagnostics.token.configured ? diagnostics.token.masked : 'Not configured' }}
                            </div>
                        </div>
                        <Link :href="route('portfolios.show', portfolio.id)" class="inline-flex h-10 w-full items-center justify-center rounded-xl bg-indigo-600 text-xs font-black uppercase tracking-widest text-white hover:bg-indigo-500">
                            Open Portfolio Setup
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
