<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useFormatter } from '@/Composables/useFormatter';
import { AlertTriangle, CheckCircle2, Clock3, Globe, Save, Settings2, WalletCards } from 'lucide-vue-next';

const props = defineProps({
    portfolio: { type: Object, required: true },
    brokerTimeObservation: {
        type: Object,
        default: () => ({
            available: false,
            status: 'unknown',
            message: 'No broker server time observation has been received from MT5 yet.',
        }),
    },
});

const { formatDateTime } = useFormatter();
const timezoneOptions = Array.from({ length: 27 }, (_, i) => i - 12);
const displayTimezoneOptions = [
    { value: 'Asia/Jakarta', label: 'Asia/Jakarta - WIB' },
    { value: 'UTC', label: 'UTC' },
    { value: 'Asia/Singapore', label: 'Asia/Singapore' },
    { value: 'Asia/Tokyo', label: 'Asia/Tokyo' },
    { value: 'Europe/London', label: 'Europe/London' },
    { value: 'America/New_York', label: 'America/New_York' },
];
const connectionTypeOptions = [
    { value: 'manual', label: 'Manual Journal' },
    { value: 'webhook', label: 'MT5 Webhook / UltraSync' },
    { value: 'broker', label: 'Legacy Broker API' },
];
const brokerPlatformOptions = [
    { value: '', label: 'Not specified' },
    { value: 'mt5', label: 'MetaTrader 5' },
    { value: 'mt4', label: 'MetaTrader 4' },
    { value: 'other', label: 'Other Platform' },
];

const form = useForm({
    name: props.portfolio.name,
    currency: props.portfolio.currency,
    connection_type: props.portfolio.connection_type || 'manual',
    broker_platform: props.portfolio.broker_platform || '',
    broker_name: props.portfolio.broker_name || '',
    broker_server: props.portfolio.broker_server || '',
    meta_api_account_id: props.portfolio.meta_api_account_id || '',
    display_timezone: props.portfolio.display_timezone || 'Asia/Jakarta',
    broker_timezone_mode: props.portfolio.broker_timezone_mode || 'fixed_offset',
    broker_timezone: props.portfolio.broker_timezone ?? 0,
    broker_timezone_offset: props.portfolio.broker_timezone_offset ?? props.portfolio.broker_timezone ?? 0,
});

const brokerTimeObservation = computed(() => props.brokerTimeObservation || { status: 'unknown', message: 'No broker server time observation has been received from MT5 yet.' });
const brokerTimeSuggestedActions = computed(() => Array.isArray(brokerTimeObservation.value.suggested_actions) ? brokerTimeObservation.value.suggested_actions : []);
const isNewYorkCloseMode = computed(() => form.broker_timezone_mode === 'new_york_close');
const selectedOffsetLabel = computed(() => {
    if (isNewYorkCloseMode.value) return 'UTC+2 / UTC+3';
    const offset = Number(form.broker_timezone_offset ?? 0);
    return offset === 0 ? 'UTC+0' : (offset > 0 ? `UTC+${offset}` : `UTC${offset}`);
});
const selectedBrokerModeTitle = computed(() => isNewYorkCloseMode.value ? 'New York Close / DST-aware' : 'Fixed UTC Offset');
const selectedConnectionTypeLabel = computed(() => connectionTypeOptions.find((option) => option.value === form.connection_type)?.label || 'Manual Journal');
const selectedBrokerPlatformLabel = computed(() => brokerPlatformOptions.find((option) => option.value === form.broker_platform)?.label || 'Not specified');
const auditClass = computed(() => ({
    matched: 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-100',
    mismatched: 'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-100',
    unknown: 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-100',
}[brokerTimeObservation.value.status] || 'border-gray-200 bg-gray-50 text-gray-900 dark:border-slate-800 dark:bg-slate-950 dark:text-white'));

const setBrokerMode = (mode) => {
    form.broker_timezone_mode = mode;
    if (mode === 'new_york_close') {
        form.broker_timezone = 2;
        form.broker_timezone_offset = 2;
    }
};

const applyBrokerTimeSuggestion = (action) => {
    if (!action) return;
    form.broker_timezone_mode = action.broker_timezone_mode || 'fixed_offset';
    form.broker_timezone = action.broker_timezone ?? action.broker_timezone_offset ?? 0;
    form.broker_timezone_offset = action.broker_timezone_offset ?? action.broker_timezone ?? 0;
};

const submit = () => {
    const resolvedOffset = isNewYorkCloseMode.value ? 2 : Number(form.broker_timezone_offset ?? 0);
    form.broker_timezone = resolvedOffset;
    form.broker_timezone_offset = resolvedOffset;
    form.broker_platform = form.broker_platform || null;
    form.broker_name = form.broker_name || null;
    form.broker_server = form.broker_server || null;
    form.meta_api_account_id = form.meta_api_account_id || null;
    form.put(route('portfolios.update', props.portfolio.id), { preserveScroll: true });
};
</script>

<template>
    <div class="animate-in fade-in slide-in-from-bottom-2 duration-300">
        <form class="overflow-hidden rounded-3xl border border-gray-200/70 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900" @submit.prevent="submit">
            <div class="border-b border-gray-100 px-6 py-6 dark:border-slate-800">
                <div class="flex flex-col gap-5 md:flex-row md:items-start md:justify-between">
                    <div class="flex items-start gap-3">
                        <div class="rounded-2xl bg-indigo-600 p-3 text-white"><Settings2 class="h-5 w-5" /></div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-indigo-500 dark:text-indigo-400">Portfolio Control</p>
                            <h3 class="mt-1 text-xl font-black tracking-tight text-gray-950 dark:text-white">Portfolio Settings</h3>
                            <p class="mt-3 max-w-2xl text-sm leading-6 text-gray-500 dark:text-slate-400">Manage the portfolio identity, broker metadata, and MT5 time normalization profile.</p>
                        </div>
                    </div>
                    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/60 px-4 py-3 dark:border-indigo-900/40 dark:bg-indigo-950/20">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Active Profile</p>
                        <p class="mt-2 text-sm font-black text-gray-950 dark:text-white">{{ selectedOffsetLabel }} broker</p>
                        <p class="mt-1 text-[10px] font-semibold text-indigo-500 dark:text-indigo-400">{{ selectedConnectionTypeLabel }}</p>
                    </div>
                </div>
            </div>

            <div class="grid gap-6 p-6 xl:grid-cols-[minmax(0,1fr)_380px]">
                <div class="space-y-6">
                    <section class="rounded-2xl border border-gray-100 bg-gray-50/70 p-5 dark:border-slate-800 dark:bg-slate-950/40">
                        <div class="mb-5 flex items-center gap-3">
                            <WalletCards class="h-4 w-4 text-gray-500" />
                            <div><h4 class="text-sm font-black text-gray-950 dark:text-white">Basic Information</h4><p class="text-xs font-medium text-gray-400 dark:text-slate-500">Core portfolio fields.</p></div>
                        </div>
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Portfolio Name</label>
                                <input v-model="form.name" type="text" class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold dark:border-slate-800 dark:bg-slate-950 dark:text-white" placeholder="My Trading Portfolio" />
                                <p v-if="form.errors.name" class="mt-2 text-xs font-bold text-rose-500">{{ form.errors.name }}</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Currency</label>
                                <select v-model="form.currency" class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold dark:border-slate-800 dark:bg-slate-950 dark:text-white">
                                    <option value="USD">USD - US Dollar</option><option value="EUR">EUR - Euro</option><option value="GBP">GBP - British Pound</option><option value="IDR">IDR - Indonesian Rupiah</option>
                                </select>
                                <p v-if="form.errors.currency" class="mt-2 text-xs font-bold text-rose-500">{{ form.errors.currency }}</p>
                            </div>
                            <div class="md:col-span-2">
                                <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Display Timezone</label>
                                <select v-model="form.display_timezone" class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold dark:border-slate-800 dark:bg-slate-950 dark:text-white">
                                    <option v-for="tz in displayTimezoneOptions" :key="tz.value" :value="tz.value">{{ tz.label }}</option>
                                </select>
                                <p v-if="form.errors.display_timezone" class="mt-2 text-xs font-bold text-rose-500">{{ form.errors.display_timezone }}</p>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-gray-100 bg-gray-50/70 p-5 dark:border-slate-800 dark:bg-slate-950/40">
                        <div class="mb-5 flex items-center gap-3">
                            <Globe class="h-4 w-4 text-sky-500" />
                            <div><h4 class="text-sm font-black text-gray-950 dark:text-white">Broker Profile</h4><p class="text-xs font-medium text-gray-400 dark:text-slate-500">Fields mapped to the editable portfolio broker columns.</p></div>
                        </div>
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Connection Type</label>
                                <select v-model="form.connection_type" class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold dark:border-slate-800 dark:bg-slate-950 dark:text-white">
                                    <option v-for="option in connectionTypeOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                                </select>
                                <p v-if="form.errors.connection_type" class="mt-2 text-xs font-bold text-rose-500">{{ form.errors.connection_type }}</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Broker Platform</label>
                                <select v-model="form.broker_platform" class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold dark:border-slate-800 dark:bg-slate-950 dark:text-white">
                                    <option v-for="option in brokerPlatformOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                                </select>
                                <p v-if="form.errors.broker_platform" class="mt-2 text-xs font-bold text-rose-500">{{ form.errors.broker_platform }}</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Broker Name</label>
                                <input v-model="form.broker_name" type="text" class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold dark:border-slate-800 dark:bg-slate-950 dark:text-white" placeholder="Exness, IC Markets, FBS" />
                                <p v-if="form.errors.broker_name" class="mt-2 text-xs font-bold text-rose-500">{{ form.errors.broker_name }}</p>
                            </div>
                            <div>
                                <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Broker Server</label>
                                <input v-model="form.broker_server" type="text" class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold dark:border-slate-800 dark:bg-slate-950 dark:text-white" placeholder="Broker-Live01" />
                                <p v-if="form.errors.broker_server" class="mt-2 text-xs font-bold text-rose-500">{{ form.errors.broker_server }}</p>
                            </div>
                            <div class="md:col-span-2">
                                <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Integration Account Reference</label>
                                <input v-model="form.meta_api_account_id" type="text" class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold dark:border-slate-800 dark:bg-slate-950 dark:text-white" placeholder="Optional reference for legacy integration." />
                                <p v-if="form.errors.meta_api_account_id" class="mt-2 text-xs font-bold text-rose-500">{{ form.errors.meta_api_account_id }}</p>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-gray-100 bg-gray-50/70 p-5 dark:border-slate-800 dark:bg-slate-950/40">
                        <div class="mb-5 flex items-center gap-3"><Clock3 class="h-4 w-4 text-indigo-500" /><div><h4 class="text-sm font-black text-gray-950 dark:text-white">Broker Time Profile</h4><p class="text-xs font-medium text-gray-400 dark:text-slate-500">Choose how this broker handles MT5 server time.</p></div></div>
                        <div class="grid gap-4 md:grid-cols-2">
                            <button type="button" class="rounded-2xl border p-4 text-left transition-all" :class="form.broker_timezone_mode === 'fixed_offset' ? 'border-indigo-300 bg-indigo-50 dark:border-indigo-700/70 dark:bg-indigo-950/30' : 'border-gray-200 bg-white dark:border-slate-800 dark:bg-slate-950'" @click="setBrokerMode('fixed_offset')"><p class="text-sm font-black text-gray-950 dark:text-white">Fixed UTC Offset</p><p class="mt-2 text-xs leading-5 text-gray-500 dark:text-slate-400">Use one UTC offset all year.</p><CheckCircle2 v-if="form.broker_timezone_mode === 'fixed_offset'" class="mt-3 h-5 w-5 text-indigo-500" /></button>
                            <button type="button" class="rounded-2xl border p-4 text-left transition-all" :class="form.broker_timezone_mode === 'new_york_close' ? 'border-indigo-300 bg-indigo-50 dark:border-indigo-700/70 dark:bg-indigo-950/30' : 'border-gray-200 bg-white dark:border-slate-800 dark:bg-slate-950'" @click="setBrokerMode('new_york_close')"><p class="text-sm font-black text-gray-950 dark:text-white">New York Close</p><p class="mt-2 text-xs leading-5 text-gray-500 dark:text-slate-400">Use UTC+2 / UTC+3 with DST.</p><CheckCircle2 v-if="form.broker_timezone_mode === 'new_york_close'" class="mt-3 h-5 w-5 text-indigo-500" /></button>
                        </div>
                        <div v-if="!isNewYorkCloseMode" class="mt-5 max-w-sm">
                            <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Fixed UTC Offset</label>
                            <select v-model="form.broker_timezone_offset" class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold dark:border-slate-800 dark:bg-slate-950 dark:text-white"><option v-for="tz in timezoneOptions" :key="tz" :value="tz">UTC {{ tz >= 0 ? '+' : '' }}{{ tz }}:00</option></select>
                            <p v-if="form.errors.broker_timezone_offset" class="mt-2 text-xs font-bold text-rose-500">{{ form.errors.broker_timezone_offset }}</p>
                        </div>
                    </section>
                </div>

                <aside class="space-y-4">
                    <div class="rounded-2xl border border-gray-100 bg-gray-50/70 p-5 dark:border-slate-800 dark:bg-slate-950/40">
                        <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-gray-400 dark:text-slate-500">Summary</p>
                        <div class="mt-4 space-y-3">
                            <div class="flex items-center justify-between gap-4"><span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Portfolio</span><span class="truncate text-right text-xs font-black text-gray-950 dark:text-white">{{ form.name || 'Untitled' }}</span></div>
                            <div class="flex items-center justify-between gap-4"><span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Connection</span><span class="text-right text-xs font-black text-gray-950 dark:text-white">{{ selectedConnectionTypeLabel }}</span></div>
                            <div class="flex items-center justify-between gap-4"><span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Platform</span><span class="text-right text-xs font-black text-gray-950 dark:text-white">{{ selectedBrokerPlatformLabel }}</span></div>
                            <div class="flex items-center justify-between gap-4"><span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Broker</span><span class="truncate text-right text-xs font-black text-gray-950 dark:text-white">{{ form.broker_name || 'Not set' }}</span></div>
                            <div class="flex items-center justify-between gap-4"><span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Server</span><span class="truncate text-right text-xs font-black text-gray-950 dark:text-white">{{ form.broker_server || 'Not set' }}</span></div>
                            <div class="flex items-center justify-between gap-4"><span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Broker Time</span><span class="text-right text-xs font-black text-gray-950 dark:text-white">{{ selectedBrokerModeTitle }}</span></div>
                            <div class="flex items-center justify-between gap-4"><span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Offset</span><span class="text-xs font-black text-indigo-600 dark:text-indigo-400">{{ selectedOffsetLabel }}</span></div>
                        </div>
                    </div>

                    <div class="rounded-2xl border p-5" :class="auditClass">
                        <div class="flex gap-3"><Clock3 class="mt-0.5 h-4 w-4 shrink-0" /><div><p class="text-xs font-black">Broker time audit · {{ brokerTimeObservation.status }}</p><p class="mt-2 text-xs font-medium leading-5">{{ brokerTimeObservation.message }}</p><div v-if="brokerTimeObservation.available" class="mt-3 space-y-2 text-xs font-semibold"><div class="flex items-center justify-between gap-3"><span>Observed</span><span class="font-black">{{ brokerTimeObservation.observed_offset_label }}</span></div><div class="flex items-center justify-between gap-3"><span>Expected</span><span class="font-black">{{ brokerTimeObservation.expected_offset_label }}</span></div><div class="flex items-center justify-between gap-3"><span>Observed at</span><span class="text-right font-black">{{ formatDateTime(brokerTimeObservation.observed_at_utc) }}</span></div></div><div v-if="brokerTimeSuggestedActions.length" class="mt-4 space-y-2"><button v-for="action in brokerTimeSuggestedActions" :key="action.type" type="button" class="w-full rounded-xl border border-current/20 bg-white/70 px-3 py-2 text-left text-xs font-black dark:bg-slate-950/40" @click="applyBrokerTimeSuggestion(action)">{{ action.label }}<span v-if="action.description" class="mt-1 block text-[10px] font-semibold leading-4 opacity-75">{{ action.description }}</span></button></div></div></div>
                    </div>

                    <div class="rounded-2xl border border-amber-100 bg-amber-50/70 p-5 dark:border-amber-900/40 dark:bg-amber-950/20">
                        <div class="flex gap-3"><AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" /><div><p class="text-xs font-black text-amber-900 dark:text-amber-200">Broker time affects imported history.</p><p class="mt-2 text-xs font-medium leading-5 text-amber-800/80 dark:text-amber-200/70">Broker name and server are metadata. Time settings affect MT5 normalization.</p></div></div>
                    </div>
                </aside>
            </div>

            <div class="flex flex-col gap-3 border-t border-gray-100 bg-gray-50 px-6 py-5 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-950/60">
                <p class="text-xs font-medium text-gray-400 dark:text-slate-500">Only editable portfolio metadata is shown here. Sync status fields stay system-managed.</p>
                <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-indigo-600 px-7 py-3 text-sm font-black text-white transition-all hover:bg-indigo-700 disabled:opacity-50"><Save v-if="!form.processing" class="h-4 w-4" /><span v-else class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white" />Save Changes</button>
            </div>
        </form>
    </div>
</template>
