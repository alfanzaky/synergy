<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useFormatter } from '@/Composables/useFormatter';
import {
    AlertTriangle,
    CheckCircle2,
    Clock3,
    Globe,
    Save,
    Settings2,
    WalletCards,
} from 'lucide-vue-next';

const props = defineProps({
    portfolio: {
        type: Object,
        required: true,
    },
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

const form = useForm({
    name: props.portfolio.name,
    currency: props.portfolio.currency,
    display_timezone: props.portfolio.display_timezone || 'Asia/Jakarta',
    broker_timezone_mode: props.portfolio.broker_timezone_mode || 'fixed_offset',
    broker_timezone: props.portfolio.broker_timezone ?? 0,
    broker_timezone_offset:
        props.portfolio.broker_timezone_offset
        ?? props.portfolio.broker_timezone
        ?? 0,
});

const brokerTimeObservation = computed(() => props.brokerTimeObservation || {
    available: false,
    status: 'unknown',
    message: 'No broker server time observation has been received from MT5 yet.',
});

const brokerTimeAuditStatusClass = computed(() => ({
    matched: 'border-emerald-100 bg-emerald-50/80 dark:border-emerald-500/20 dark:bg-emerald-500/10',
    mismatched: 'border-rose-100 bg-rose-50/80 dark:border-rose-500/20 dark:bg-rose-500/10',
    unknown: 'border-amber-100 bg-amber-50/80 dark:border-amber-500/20 dark:bg-amber-500/10',
}[brokerTimeObservation.value.status] || 'border-gray-100 bg-gray-50/70 dark:border-slate-800 dark:bg-slate-950/40'));

const brokerTimeAuditIconClass = computed(() => ({
    matched: 'text-emerald-600 dark:text-emerald-400',
    mismatched: 'text-rose-600 dark:text-rose-400',
    unknown: 'text-amber-600 dark:text-amber-400',
}[brokerTimeObservation.value.status] || 'text-gray-500 dark:text-slate-400'));

const brokerTimeAuditTextClass = computed(() => ({
    matched: 'text-emerald-900 dark:text-emerald-100',
    mismatched: 'text-rose-900 dark:text-rose-100',
    unknown: 'text-amber-900 dark:text-amber-100',
}[brokerTimeObservation.value.status] || 'text-gray-950 dark:text-white'));

const brokerTimeAuditMutedClass = computed(() => ({
    matched: 'text-emerald-700/80 dark:text-emerald-200/80',
    mismatched: 'text-rose-700/80 dark:text-rose-200/80',
    unknown: 'text-amber-800/80 dark:text-amber-200/80',
}[brokerTimeObservation.value.status] || 'text-gray-500 dark:text-slate-400'));

const brokerTimeSuggestedActions = computed(() => {
    return Array.isArray(brokerTimeObservation.value.suggested_actions)
        ? brokerTimeObservation.value.suggested_actions
        : [];
});

const applyBrokerTimeSuggestion = (action) => {
    if (!action) return;

    form.broker_timezone_mode = action.broker_timezone_mode || 'fixed_offset';
    form.broker_timezone = action.broker_timezone ?? action.broker_timezone_offset ?? 0;
    form.broker_timezone_offset = action.broker_timezone_offset ?? action.broker_timezone ?? 0;
};

const isNewYorkCloseMode = computed(() => form.broker_timezone_mode === 'new_york_close');

const selectedOffsetLabel = computed(() => {
    if (isNewYorkCloseMode.value) return 'UTC+2 / UTC+3';

    const offset = Number(form.broker_timezone_offset ?? 0);
    if (offset === 0) return 'UTC+0';

    return offset > 0 ? `UTC+${offset}` : `UTC${offset}`;
});

const selectedBrokerModeTitle = computed(() => {
    return isNewYorkCloseMode.value
        ? 'New York Close / DST-aware'
        : 'Fixed UTC Offset';
});

const selectedBrokerModeHelp = computed(() => {
    if (isNewYorkCloseMode.value) {
        return 'Broker server time follows New York close and automatically shifts between UTC+2 and UTC+3.';
    }

    return 'Broker server time uses one fixed UTC offset. This is separate from the timezone used to display dates in the UI.';
});

const setBrokerMode = (mode) => {
    form.broker_timezone_mode = mode;

    if (mode === 'new_york_close') {
        form.broker_timezone = 2;
        form.broker_timezone_offset = 2;
    }
};

const submit = () => {
    const resolvedOffset = isNewYorkCloseMode.value
        ? 2
        : Number(form.broker_timezone_offset ?? 0);

    form.broker_timezone = resolvedOffset;
    form.broker_timezone_offset = resolvedOffset;

    form.put(route('portfolios.update', props.portfolio.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <div class="animate-in fade-in slide-in-from-bottom-2 duration-300">
        <form
            class="overflow-hidden rounded-3xl border border-gray-200/70 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
            @submit.prevent="submit"
        >
            <div class="border-b border-gray-100 bg-gradient-to-br from-white via-gray-50 to-indigo-50/40 px-6 py-6 dark:border-slate-800 dark:from-slate-900 dark:via-slate-900 dark:to-indigo-950/20">
                <div class="flex flex-col gap-5 md:flex-row md:items-start md:justify-between">
                    <div>
                        <div class="flex items-center gap-3">
                            <div class="rounded-2xl bg-indigo-600 p-3 text-white shadow-lg shadow-indigo-200 dark:shadow-none">
                                <Settings2 class="h-5 w-5" />
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-indigo-500 dark:text-indigo-400">Portfolio Control</p>
                                <h3 class="mt-1 text-xl font-black tracking-tight text-gray-950 dark:text-white">Portfolio Settings</h3>
                            </div>
                        </div>
                        <p class="mt-4 max-w-2xl text-sm leading-6 text-gray-500 dark:text-slate-400">
                            Broker server time is used for MT5 normalization. Display timezone is only for how dates appear in the UI.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-indigo-100 bg-white/80 px-4 py-3 shadow-sm backdrop-blur dark:border-indigo-900/40 dark:bg-slate-950/60">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Active Time Profile</p>
                        <div class="mt-2 flex items-center gap-2">
                            <Clock3 class="h-4 w-4 text-indigo-500" />
                            <span class="text-sm font-black text-gray-950 dark:text-white">{{ selectedOffsetLabel }} broker</span>
                        </div>
                        <p class="mt-1 text-[10px] font-semibold text-indigo-500 dark:text-indigo-400">Display {{ form.display_timezone }}</p>
                    </div>
                </div>
            </div>

            <div class="grid gap-6 p-6 xl:grid-cols-[minmax(0,1fr)_380px]">
                <div class="space-y-6">
                    <section class="rounded-2xl border border-gray-100 bg-gray-50/70 p-5 dark:border-slate-800 dark:bg-slate-950/40">
                        <div class="mb-5 flex items-center gap-3">
                            <div class="rounded-xl bg-white p-2 text-gray-500 shadow-sm dark:bg-slate-900 dark:text-slate-300">
                                <WalletCards class="h-4 w-4" />
                            </div>
                            <div>
                                <h4 class="text-sm font-black text-gray-950 dark:text-white">Basic Information</h4>
                                <p class="text-xs font-medium text-gray-400 dark:text-slate-500">Name, currency, and UI display timezone.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div>
                                <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Portfolio Name</label>
                                <input v-model="form.name" type="text" class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold text-gray-900 transition-all placeholder:text-gray-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-800 dark:bg-slate-950 dark:text-white dark:placeholder:text-slate-600" placeholder="My Trading Portfolio" />
                                <p v-if="form.errors.name" class="mt-2 text-xs font-bold text-rose-500">{{ form.errors.name }}</p>
                            </div>

                            <div>
                                <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Currency</label>
                                <select v-model="form.currency" class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold text-gray-900 transition-all focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-800 dark:bg-slate-950 dark:text-white">
                                    <option value="USD">USD - US Dollar</option>
                                    <option value="EUR">EUR - Euro</option>
                                    <option value="GBP">GBP - British Pound</option>
                                    <option value="IDR">IDR - Indonesian Rupiah</option>
                                </select>
                                <p v-if="form.errors.currency" class="mt-2 text-xs font-bold text-rose-500">{{ form.errors.currency }}</p>
                            </div>

                            <div class="md:col-span-2">
                                <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Display Timezone</label>
                                <select v-model="form.display_timezone" class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold text-gray-900 transition-all focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-800 dark:bg-slate-950 dark:text-white">
                                    <option v-for="tz in displayTimezoneOptions" :key="tz.value" :value="tz.value">{{ tz.label }}</option>
                                </select>
                                <p class="mt-2 text-xs font-medium leading-5 text-gray-500 dark:text-slate-400">
                                    This only changes how timestamps are shown in the UI. It does not validate or normalize MT5 broker server time.
                                </p>
                                <p v-if="form.errors.display_timezone" class="mt-2 text-xs font-bold text-rose-500">{{ form.errors.display_timezone }}</p>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-gray-100 bg-gray-50/70 p-5 dark:border-slate-800 dark:bg-slate-950/40">
                        <div class="mb-5 flex items-center gap-3">
                            <div class="rounded-xl bg-white p-2 text-indigo-500 shadow-sm dark:bg-slate-900 dark:text-indigo-400">
                                <Globe class="h-4 w-4" />
                            </div>
                            <div>
                                <h4 class="text-sm font-black text-gray-950 dark:text-white">Broker Time Profile</h4>
                                <p class="text-xs font-medium text-gray-400 dark:text-slate-500">Choose how this broker handles MT5 server time.</p>
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <button type="button" class="rounded-2xl border p-4 text-left transition-all" :class="form.broker_timezone_mode === 'fixed_offset' ? 'border-indigo-300 bg-indigo-50 shadow-sm dark:border-indigo-700/70 dark:bg-indigo-950/30' : 'border-gray-200 bg-white hover:border-indigo-200 hover:bg-indigo-50/40 dark:border-slate-800 dark:bg-slate-950 dark:hover:border-indigo-900 dark:hover:bg-indigo-950/20'" @click="setBrokerMode('fixed_offset')">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-black text-gray-950 dark:text-white">Fixed UTC Offset</p>
                                        <p class="mt-2 text-xs leading-5 text-gray-500 dark:text-slate-400">Use this when broker server time stays on one UTC offset all year.</p>
                                    </div>
                                    <CheckCircle2 v-if="form.broker_timezone_mode === 'fixed_offset'" class="h-5 w-5 shrink-0 text-indigo-500" />
                                </div>
                            </button>

                            <button type="button" class="rounded-2xl border p-4 text-left transition-all" :class="form.broker_timezone_mode === 'new_york_close' ? 'border-indigo-300 bg-indigo-50 shadow-sm dark:border-indigo-700/70 dark:bg-indigo-950/30' : 'border-gray-200 bg-white hover:border-indigo-200 hover:bg-indigo-50/40 dark:border-slate-800 dark:bg-slate-950 dark:hover:border-indigo-900 dark:hover:bg-indigo-950/20'" @click="setBrokerMode('new_york_close')">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-black text-gray-950 dark:text-white">New York Close</p>
                                        <p class="mt-2 text-xs leading-5 text-gray-500 dark:text-slate-400">Uses UTC+2 / UTC+3 automatically based on New York DST.</p>
                                    </div>
                                    <CheckCircle2 v-if="form.broker_timezone_mode === 'new_york_close'" class="h-5 w-5 shrink-0 text-indigo-500" />
                                </div>
                            </button>
                        </div>

                        <div v-if="!isNewYorkCloseMode" class="mt-5 max-w-sm">
                            <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">Fixed UTC Offset</label>
                            <select v-model="form.broker_timezone_offset" class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold text-gray-900 transition-all focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-800 dark:bg-slate-950 dark:text-white">
                                <option v-for="tz in timezoneOptions" :key="tz" :value="tz">UTC {{ tz >= 0 ? '+' : '' }}{{ tz }}:00</option>
                            </select>
                            <p v-if="form.errors.broker_timezone_offset" class="mt-2 text-xs font-bold text-rose-500">{{ form.errors.broker_timezone_offset }}</p>
                        </div>

                        <div class="mt-5 rounded-2xl border border-indigo-100 bg-indigo-50/60 p-4 dark:border-indigo-900/40 dark:bg-indigo-950/20">
                            <div class="flex gap-3">
                                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-indigo-500 dark:text-indigo-400" />
                                <p class="text-xs font-bold leading-5 text-indigo-700 dark:text-indigo-300">{{ selectedBrokerModeHelp }}</p>
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="space-y-4">
                    <div class="rounded-2xl border border-gray-100 bg-gray-50/70 p-5 dark:border-slate-800 dark:bg-slate-950/40">
                        <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-gray-400 dark:text-slate-500">Summary</p>
                        <div class="mt-4 space-y-3">
                            <div class="flex items-center justify-between gap-4"><span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Portfolio</span><span class="truncate text-right text-xs font-black text-gray-950 dark:text-white">{{ form.name || 'Untitled' }}</span></div>
                            <div class="flex items-center justify-between gap-4"><span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Currency</span><span class="text-xs font-black text-gray-950 dark:text-white">{{ form.currency }}</span></div>
                            <div class="flex items-center justify-between gap-4"><span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Display TZ</span><span class="text-right text-xs font-black text-gray-950 dark:text-white">{{ form.display_timezone }}</span></div>
                            <div class="flex items-center justify-between gap-4"><span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Broker Time</span><span class="text-right text-xs font-black text-gray-950 dark:text-white">{{ selectedBrokerModeTitle }}</span></div>
                            <div class="flex items-center justify-between gap-4"><span class="text-xs font-semibold text-gray-500 dark:text-slate-400">Offset</span><span class="text-xs font-black text-indigo-600 dark:text-indigo-400">{{ selectedOffsetLabel }}</span></div>
                        </div>
                    </div>

                    <div class="rounded-2xl border p-5" :class="brokerTimeAuditStatusClass">
                        <div class="flex gap-3">
                            <Clock3 class="mt-0.5 h-4 w-4 shrink-0" :class="brokerTimeAuditIconClass" />
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-xs font-black" :class="brokerTimeAuditTextClass">Broker time audit</p>
                                    <span class="rounded-full border border-current/20 px-2 py-0.5 text-[9px] font-black uppercase tracking-widest" :class="brokerTimeAuditTextClass">{{ brokerTimeObservation.status }}</span>
                                </div>
                                <p class="mt-2 text-xs font-medium leading-5" :class="brokerTimeAuditMutedClass">{{ brokerTimeObservation.message }}</p>
                                <div v-if="brokerTimeObservation.available" class="mt-3 space-y-2 text-xs font-semibold" :class="brokerTimeAuditMutedClass">
                                    <div class="flex items-center justify-between gap-3"><span>Observed</span><span class="font-black">{{ brokerTimeObservation.observed_offset_label }}</span></div>
                                    <div class="flex items-center justify-between gap-3"><span>Expected</span><span class="font-black">{{ brokerTimeObservation.expected_offset_label }}</span></div>
                                    <div class="flex items-center justify-between gap-3"><span>Profile</span><span class="text-right font-black">{{ brokerTimeObservation.portfolio_timezone_label }}</span></div>
                                    <div class="flex items-center justify-between gap-3"><span>Observed at</span><span class="text-right font-black">{{ formatDateTime(brokerTimeObservation.observed_at_utc) }} · {{ form.display_timezone }}</span></div>
                                </div>
                                <p v-else class="mt-3 text-xs font-medium leading-5" :class="brokerTimeAuditMutedClass">Run the latest UltraSync EA package to send broker server offset metadata.</p>
                                <div v-if="brokerTimeSuggestedActions.length" class="mt-4 space-y-2">
                                    <p class="text-[10px] font-black uppercase tracking-widest" :class="brokerTimeAuditTextClass">Suggested fix</p>
                                    <button v-for="action in brokerTimeSuggestedActions" :key="action.type" type="button" class="w-full rounded-xl border border-current/20 bg-white/70 px-3 py-2 text-left text-xs font-black transition hover:bg-white dark:bg-slate-950/40 dark:hover:bg-slate-950" :class="brokerTimeAuditTextClass" @click="applyBrokerTimeSuggestion(action)">
                                        {{ action.label }}
                                        <span v-if="action.description" class="mt-1 block text-[10px] font-semibold leading-4 opacity-75">{{ action.description }}</span>
                                    </button>
                                    <p class="text-[10px] font-semibold leading-4" :class="brokerTimeAuditMutedClass">This only updates broker time. Display timezone stays separate.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-amber-100 bg-amber-50/70 p-5 dark:border-amber-900/40 dark:bg-amber-950/20">
                        <div class="flex gap-3">
                            <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                            <div>
                                <p class="text-xs font-black text-amber-900 dark:text-amber-200">Changing broker time affects imported history.</p>
                                <p class="mt-2 text-xs font-medium leading-5 text-amber-800/80 dark:text-amber-200/70">Display timezone only changes presentation. If old MT5 history was imported using the wrong broker timezone, re-import or re-sync after fixing broker profile.</p>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>

            <div class="flex flex-col gap-3 border-t border-gray-100 bg-gray-50 px-6 py-5 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-950/60">
                <p class="text-xs font-medium text-gray-400 dark:text-slate-500">Broker server time and display timezone are intentionally separate.</p>
                <button type="submit" :disabled="form.processing" class="inline-flex items-center justify-center gap-2 rounded-2xl bg-indigo-600 px-7 py-3 text-sm font-black text-white shadow-lg shadow-indigo-200 transition-all hover:bg-indigo-700 disabled:opacity-50 dark:shadow-none">
                    <Save v-if="!form.processing" class="h-4 w-4" />
                    <span v-else class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white" />
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</template>
