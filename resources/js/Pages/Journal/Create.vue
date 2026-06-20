<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import TextInput from '@/Components/Common/TextInput.vue';
import InputLabel from '@/Components/Common/InputLabel.vue';
import InputError from '@/Components/Common/InputError.vue';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import { useJournalForm } from '@/Composables/useJournalForm';
import JournalTopBar from '@/Components/Domain/Journal/JournalTopBar.vue';

const props = defineProps({
    trades: {
        type: Array,
        default: () => [],
    },
    defaults: {
        type: Object,
        default: () => ({}),
    },
});

const {
    form,
    screenshotPreview,
    handleScreenshotChange,
    clearScreenshot,
    submit,
} = useJournalForm(props, { mode: 'create' });

const setupOptions = [
    'Liquidity Sweep',
    'Breakout Retest',
    'Order Block',
    'FVG Retest',
    'Support Resistance',
    'Trend Continuation',
    'Counter Trend',
    'News Reaction',
    'Other',
];

const emotionOptions = [
    'Calm',
    'Confident',
    'Anxious',
    'Fearful',
    'Greedy',
    'Frustrated',
    'Revengeful',
    'Tired',
    'Focused',
];

const mistakeOptions = [
    'FOMO',
    'Entered Early',
    'Overlot',
    'Moved SL',
    'No Confirmation',
    'Ignored Trend',
    'Chased Price',
    'Revenge Trade',
    'Closed Too Early',
    'Held Too Long',
    'News Trade',
    'No Mistake',
];

const sessionOptions = [
    'Asia',
    'London',
    'New York',
    'London + New York',
    'Full Day',
    'Custom',
];

const marketConditionOptions = [
    'Trending',
    'Ranging',
    'High Volatility',
    'Low Volatility',
    'News Driven',
    'Choppy',
];

const marketBiasOptions = [
    'Bullish',
    'Bearish',
    'Range',
    'Mixed',
    'No Trade',
];

const typeOptions = [
    { label: 'Trade Review', value: 'trade_review', description: 'Review one closed execution.' },
    { label: 'Daily Review', value: 'daily_note', description: 'Summarize the full trading day.' },
    { label: 'Free Note', value: 'free_note', description: 'Capture ideas or general notes.' },
];

const isTitleManuallyEdited = ref(false);
const fileInput = ref(null);
const isScreenshotExpanded = ref(false);

const selectedTrade = computed(() => {
    if (!form.trade_id) {
        return null;
    }

    return props.trades.find((trade) => String(trade.id) === String(form.trade_id)) ?? null;
});

const hasSelectedTrade = computed(() => form.type === 'trade_review' && selectedTrade.value);

const formatFallback = (value, fallback = '—') => {
    if (value === null || value === undefined || value === '') {
        return fallback;
    }

    return value;
};

const formatNumber = (value, digits = 2) => {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    const number = Number(value);

    if (Number.isNaN(number)) {
        return value;
    }

    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
    }).format(number);
};

const formatPrice = (value) => formatNumber(value, 5);
const formatMoney = (value) => formatNumber(value, 2);
const formatVolume = (value) => formatNumber(value, 2);

const formatDirection = (value) => (value ? String(value).toUpperCase() : 'TRADE');

const formatDateTime = (value) => {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'short',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
};

const tradeOptionLabel = (trade) => (
    `${trade.symbol} · ${formatDirection(trade.type)} · Vol ${formatVolume(trade.volume)} · #${trade.id}`
);

const tradeDirectionClass = computed(() => {
    if (selectedTrade.value?.type === 'buy') {
        return 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-300 dark:ring-emerald-900';
    }

    if (selectedTrade.value?.type === 'sell') {
        return 'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-950/30 dark:text-rose-300 dark:ring-rose-900';
    }

    return 'bg-gray-50 text-gray-700 ring-gray-200 dark:bg-slate-950 dark:text-slate-300 dark:ring-slate-800';
});

const pnlValue = computed(() => {
    if (!selectedTrade.value) {
        return null;
    }

    return selectedTrade.value.profit_loss
        ?? selectedTrade.value.calculated_profit_loss
        ?? selectedTrade.value.gross_profit_loss
        ?? null;
});

const pnlClass = computed(() => {
    const value = Number(pnlValue.value);

    if (Number.isNaN(value) || value === 0) {
        return 'text-gray-900 dark:text-white';
    }

    return value > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400';
});

const selectedTradeStats = computed(() => {
    if (!selectedTrade.value) {
        return [];
    }

    const trade = selectedTrade.value;

    return [
        { label: 'PnL', value: formatMoney(pnlValue.value), class: pnlClass.value },
        { label: 'Volume', value: formatVolume(trade.volume), class: 'text-gray-900 dark:text-white' },
        { label: 'Entry', value: formatPrice(trade.entry_price), class: 'text-gray-900 dark:text-white' },
        { label: 'Exit', value: formatPrice(trade.exit_price), class: 'text-gray-900 dark:text-white' },
    ];
});

const tradeDetailRows = computed(() => {
    if (!selectedTrade.value) {
        return [];
    }

    const trade = selectedTrade.value;

    return [
        { label: 'Trade ID', value: `#${trade.id}` },
        { label: 'Status', value: formatFallback(trade.status) },
        { label: 'Volume', value: formatVolume(trade.volume) },
        { label: 'Entry Price', value: formatPrice(trade.entry_price) },
        { label: 'Exit Price', value: formatPrice(trade.exit_price) },
        { label: 'Stop Loss', value: formatPrice(trade.sl) },
        { label: 'Take Profit', value: formatPrice(trade.tp) },
        { label: 'Swap', value: formatMoney(trade.swap) },
        { label: 'Commission', value: formatMoney(trade.commission) },
        { label: 'Opened', value: formatDateTime(trade.opened_at) },
        { label: 'Closed', value: formatDateTime(trade.closed_at) },
    ];
});

const handleTitleInput = () => {
    isTitleManuallyEdited.value = true;
};

const toggleMistakeTag = (tag) => {
    const tags = [...form.mistake_tags];
    const index = tags.indexOf(tag);

    if (index > -1) {
        tags.splice(index, 1);
    } else {
        tags.push(tag);
    }

    form.mistake_tags = tags;
};

const triggerScreenshotPicker = () => {
    fileInput.value?.click();
};

const handleScreenshotCardClick = () => {
    if (screenshotPreview.value) {
        isScreenshotExpanded.value = true;
        return;
    }

    triggerScreenshotPicker();
};

const removeScreenshot = () => {
    clearScreenshot();
    isScreenshotExpanded.value = false;
};

const closeScreenshotPreview = () => {
    isScreenshotExpanded.value = false;
};

watch([() => form.type, () => form.entry_date, () => form.trade_id], () => {
    if (isTitleManuallyEdited.value) {
        return;
    }

    if (form.type === 'daily_note') {
        form.title = `Daily Journal — ${form.entry_date}`;
        return;
    }

    if (form.type === 'trade_review') {
        const symbol = selectedTrade.value?.symbol || 'Trade';
        form.title = `${symbol} Trade Review — ${form.entry_date}`;
        return;
    }

    form.title = '';
}, { immediate: true });

onMounted(() => {
    if (!form.title && form.type === 'trade_review') {
        form.title = `Trade Review — ${form.entry_date}`;
    }
});
</script>

<template>
    <Head title="Write Trade Review" />

    <AuthenticatedLayout>
        <JournalTopBar
            title="Write Trade Review"
            subtitle="Review one execution without leaving the main workspace."
            :back-href="route('journal.index')"
            back-label="Back to Journal"
            :show-icon="true"
        />

        <div class="mt-3">
            <form
                @submit.prevent="submit"
                class="grid grid-cols-1 gap-4"
                :class="form.type === 'trade_review' ? 'xl:grid-cols-[minmax(0,1fr)_340px]' : 'xl:grid-cols-1'"
            >
                <section class="rounded-[1.75rem] border border-gray-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_280px]">
                        <div class="min-w-0 space-y-3">
                            <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_180px]">
                                <div>
                                    <InputLabel for="title" value="Review Title" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                    <TextInput
                                        id="title"
                                        v-model="form.title"
                                        type="text"
                                        class="block h-10 w-full rounded-xl border-none bg-gray-50 px-3 text-sm font-bold text-gray-900 transition-all focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-white dark:focus:ring-indigo-500/10"
                                        placeholder="e.g. XAUUSD London rejection"
                                        required
                                        autofocus
                                        @input="handleTitleInput"
                                    />
                                    <InputError class="mt-1" :message="form.errors.title" />
                                </div>

                                <div>
                                    <InputLabel for="entry_date" value="Date" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                    <TextInput
                                        id="entry_date"
                                        v-model="form.entry_date"
                                        type="date"
                                        class="block h-10 w-full rounded-xl border-none bg-gray-50 px-3 text-sm font-bold text-gray-900 transition-all focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-white dark:focus:ring-indigo-500/10"
                                        required
                                    />
                                    <InputError class="mt-1" :message="form.errors.entry_date" />
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-2">
                                <button
                                    v-for="typeOpt in typeOptions"
                                    :key="typeOpt.value"
                                    type="button"
                                    @click="form.type = typeOpt.value"
                                    class="rounded-xl border px-3 py-2 text-left transition-all"
                                    :class="[
                                        form.type === typeOpt.value
                                            ? 'border-indigo-500 bg-indigo-50 text-indigo-700 shadow-sm ring-1 ring-indigo-100 dark:border-indigo-500/70 dark:bg-indigo-950/30 dark:text-indigo-300 dark:ring-indigo-500/20'
                                            : 'border-gray-200 bg-gray-50 text-gray-500 hover:border-gray-300 hover:bg-white dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400 dark:hover:border-slate-700 dark:hover:bg-slate-900'
                                    ]"
                                >
                                    <p class="text-[10px] font-black uppercase tracking-widest">{{ typeOpt.label }}</p>
                                    <p class="mt-0.5 hidden text-[11px] font-medium opacity-70 lg:block">{{ typeOpt.description }}</p>
                                </button>
                            </div>

                            <template v-if="form.type === 'trade_review'">
                                <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]">
                                    <div>
                                        <div class="flex items-center justify-between gap-3">
                                            <InputLabel for="trade_id" value="Linked Trade" class="ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                            <span v-if="hasSelectedTrade" class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-widest ring-1" :class="tradeDirectionClass">
                                                {{ formatDirection(selectedTrade.type) }}
                                            </span>
                                        </div>
                                        <select
                                            id="trade_id"
                                            v-model="form.trade_id"
                                            class="mt-1.5 block h-10 w-full appearance-none rounded-xl border-none bg-gray-50 px-3 text-sm font-bold text-gray-700 transition-all focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-slate-300 dark:focus:ring-indigo-500/10"
                                        >
                                            <option :value="null">No trade selected</option>
                                            <option v-for="trade in trades" :key="trade.id" :value="trade.id">
                                                {{ tradeOptionLabel(trade) }}
                                            </option>
                                        </select>
                                        <InputError class="mt-1" :message="form.errors.trade_id" />
                                    </div>

                                    <div v-if="hasSelectedTrade" class="grid grid-cols-4 gap-1.5">
                                        <div v-for="stat in selectedTradeStats" :key="stat.label" class="rounded-xl bg-gray-50 px-2 py-2 dark:bg-slate-950/60">
                                            <p class="text-[8px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500">{{ stat.label }}</p>
                                            <p class="mt-0.5 truncate text-xs font-black" :class="stat.class">{{ stat.value }}</p>
                                        </div>
                                    </div>

                                    <div v-else class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-500 dark:border-slate-800 dark:bg-slate-950/50 dark:text-slate-400">
                                        Select a closed trade. The detail panel will update automatically.
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                                    <div>
                                        <InputLabel for="setup_type" value="Setup" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                        <select id="setup_type" v-model="form.setup_type" class="block h-10 w-full appearance-none rounded-xl border-none bg-gray-50 px-3 text-sm font-bold text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                            <option value="">Select Strategy</option>
                                            <option v-for="opt in setupOptions" :key="opt" :value="opt">{{ opt }}</option>
                                        </select>
                                        <InputError class="mt-1" :message="form.errors.setup_type" />
                                    </div>

                                    <div>
                                        <InputLabel for="session" value="Session" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                        <select id="session" v-model="form.session" class="block h-10 w-full appearance-none rounded-xl border-none bg-gray-50 px-3 text-sm font-bold text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                            <option value="">Select Session</option>
                                            <option v-for="opt in sessionOptions" :key="opt" :value="opt">{{ opt }}</option>
                                        </select>
                                        <InputError class="mt-1" :message="form.errors.session" />
                                    </div>

                                    <div>
                                        <InputLabel for="market_condition" value="Condition" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                        <select id="market_condition" v-model="form.market_condition" class="block h-10 w-full appearance-none rounded-xl border-none bg-gray-50 px-3 text-sm font-bold text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                            <option value="">Select Condition</option>
                                            <option v-for="opt in marketConditionOptions" :key="opt" :value="opt">{{ opt }}</option>
                                        </select>
                                        <InputError class="mt-1" :message="form.errors.market_condition" />
                                    </div>

                                    <div>
                                        <InputLabel for="market_bias" value="Bias" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                        <select id="market_bias" v-model="form.market_bias" class="block h-10 w-full appearance-none rounded-xl border-none bg-gray-50 px-3 text-sm font-bold text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                            <option value="">Select Bias</option>
                                            <option v-for="opt in marketBiasOptions" :key="opt" :value="opt">{{ opt }}</option>
                                        </select>
                                        <InputError class="mt-1" :message="form.errors.market_bias" />
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-3 lg:grid-cols-[260px_minmax(0,1fr)]">
                                    <div class="space-y-3">
                                        <div class="grid grid-cols-2 gap-2">
                                            <div>
                                                <InputLabel value="Follow Plan?" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                                <div class="flex gap-1.5">
                                                    <button type="button" @click="form.followed_plan = true" class="h-9 flex-1 rounded-xl border text-xs font-bold transition-all" :class="form.followed_plan === true ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-transparent bg-gray-50 text-gray-700 dark:bg-slate-950 dark:text-slate-300'">Yes</button>
                                                    <button type="button" @click="form.followed_plan = false" class="h-9 flex-1 rounded-xl border text-xs font-bold transition-all" :class="form.followed_plan === false ? 'border-rose-600 bg-rose-600 text-white' : 'border-transparent bg-gray-50 text-gray-700 dark:bg-slate-950 dark:text-slate-300'">No</button>
                                                </div>
                                                <InputError class="mt-1" :message="form.errors.followed_plan" />
                                            </div>

                                            <div>
                                                <InputLabel value="Risk OK?" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                                <div class="flex gap-1.5">
                                                    <button type="button" @click="form.respected_risk = true" class="h-9 flex-1 rounded-xl border text-xs font-bold transition-all" :class="form.respected_risk === true ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-transparent bg-gray-50 text-gray-700 dark:bg-slate-950 dark:text-slate-300'">Yes</button>
                                                    <button type="button" @click="form.respected_risk = false" class="h-9 flex-1 rounded-xl border text-xs font-bold transition-all" :class="form.respected_risk === false ? 'border-rose-600 bg-rose-600 text-white' : 'border-transparent bg-gray-50 text-gray-700 dark:bg-slate-950 dark:text-slate-300'">No</button>
                                                </div>
                                                <InputError class="mt-1" :message="form.errors.respected_risk" />
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-[minmax(0,1fr)_112px] gap-2">
                                            <div>
                                                <InputLabel for="emotion" value="Emotion" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                                <select id="emotion" v-model="form.emotion" class="block h-9 w-full appearance-none rounded-xl border-none bg-gray-50 px-3 text-sm font-bold text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                                    <option value="">Select</option>
                                                    <option v-for="opt in emotionOptions" :key="opt" :value="opt">{{ opt }}</option>
                                                </select>
                                                <InputError class="mt-1" :message="form.errors.emotion" />
                                            </div>

                                            <div>
                                                <InputLabel value="Score" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                                <select v-model="form.discipline_score" class="block h-9 w-full appearance-none rounded-xl border-none bg-gray-50 px-3 text-sm font-black text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                                    <option :value="null">—</option>
                                                    <option v-for="score in 10" :key="score" :value="score">{{ score }}/10</option>
                                                </select>
                                                <InputError class="mt-1" :message="form.errors.discipline_score" />
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <InputLabel value="Mistake Tags" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                        <div class="flex max-h-[82px] flex-wrap gap-1.5 overflow-hidden">
                                            <button
                                                v-for="mistakeOpt in mistakeOptions"
                                                :key="mistakeOpt"
                                                type="button"
                                                @click="toggleMistakeTag(mistakeOpt)"
                                                class="h-7 rounded-lg border px-2.5 text-[11px] font-bold transition-all"
                                                :class="form.mistake_tags.includes(mistakeOpt) ? 'border-rose-200 bg-rose-50 text-rose-600 dark:border-rose-800 dark:bg-rose-950/20 dark:text-rose-400' : 'border-gray-200 bg-gray-50 text-gray-600 hover:bg-white dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400 dark:hover:bg-slate-800'"
                                            >
                                                {{ mistakeOpt }}
                                            </button>
                                        </div>
                                        <InputError class="mt-1" :message="form.errors.mistake_tags" />
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]">
                                    <div>
                                        <InputLabel for="lesson" value="Main Lesson" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                        <textarea id="lesson" v-model="form.lesson" rows="2" class="block w-full resize-none rounded-xl border-none bg-gray-50 p-3 text-sm font-medium leading-relaxed text-gray-700 focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-slate-300 dark:focus:ring-indigo-500/10" placeholder="One lesson from this trade."></textarea>
                                        <InputError class="mt-1" :message="form.errors.lesson" />
                                    </div>

                                    <div>
                                        <InputLabel for="content" value="Execution Notes" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                        <textarea id="content" v-model="form.content" rows="3" class="block w-full resize-none rounded-xl border-none bg-gray-50 p-3 text-sm font-medium leading-relaxed text-gray-700 focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-slate-300 dark:focus:ring-indigo-500/10" placeholder="Setup, confirmation, execution quality, mistake, next improvement." required></textarea>
                                        <InputError class="mt-1" :message="form.errors.content" />
                                    </div>
                                </div>
                            </template>

                            <template v-if="form.type === 'daily_note'">
                                <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                                    <div>
                                        <InputLabel for="daily_session" value="Session" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                        <select id="daily_session" v-model="form.session" class="block h-10 w-full rounded-xl border-none bg-gray-50 px-3 font-bold text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                            <option value="">Select Session</option>
                                            <option v-for="opt in sessionOptions" :key="opt" :value="opt">{{ opt }}</option>
                                        </select>
                                    </div>

                                    <div>
                                        <InputLabel for="daily_market_bias" value="Bias" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                        <select id="daily_market_bias" v-model="form.market_bias" class="block h-10 w-full rounded-xl border-none bg-gray-50 px-3 font-bold text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                            <option value="">Select Bias</option>
                                            <option v-for="opt in marketBiasOptions" :key="opt" :value="opt">{{ opt }}</option>
                                        </select>
                                    </div>

                                    <div>
                                        <InputLabel for="total_trades" value="Total Trades" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                        <TextInput id="total_trades" v-model="form.total_trades" type="text" inputmode="numeric" class="block h-10 w-full rounded-xl border-none bg-gray-50 px-3 font-bold text-gray-900 dark:bg-slate-950 dark:text-white" placeholder="3" />
                                    </div>

                                    <div>
                                        <InputLabel for="net_pnl" value="Net PnL" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                        <TextInput id="net_pnl" v-model="form.net_pnl" type="text" inputmode="decimal" class="block h-10 w-full rounded-xl border-none bg-gray-50 px-3 font-bold text-gray-900 dark:bg-slate-950 dark:text-white" placeholder="150.00" />
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                                    <div>
                                        <InputLabel for="trading_plan" value="Trading Plan" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                        <textarea id="trading_plan" v-model="form.trading_plan" rows="3" class="block w-full resize-none rounded-xl border-none bg-gray-50 p-3 text-sm font-medium leading-relaxed text-gray-700 dark:bg-slate-950 dark:text-slate-300" placeholder="What was the plan before trading today?"></textarea>
                                        <InputError class="mt-1" :message="form.errors.trading_plan" />
                                    </div>

                                    <div>
                                        <InputLabel for="tomorrow_focus" value="Tomorrow Focus" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                        <textarea id="tomorrow_focus" v-model="form.tomorrow_focus" rows="3" class="block w-full resize-none rounded-xl border-none bg-gray-50 p-3 text-sm font-medium leading-relaxed text-gray-700 dark:bg-slate-950 dark:text-slate-300" placeholder="Main adjustment for next session."></textarea>
                                        <InputError class="mt-1" :message="form.errors.tomorrow_focus" />
                                    </div>
                                </div>

                                <div>
                                    <InputLabel for="daily_content" value="Daily Review Notes" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                    <textarea id="daily_content" v-model="form.content" rows="4" class="block w-full resize-none rounded-xl border-none bg-gray-50 p-3 text-sm font-medium leading-relaxed text-gray-700 dark:bg-slate-950 dark:text-slate-300" placeholder="General summary of the day's trades, emotions, or market behavior." required></textarea>
                                    <InputError class="mt-1" :message="form.errors.content" />
                                </div>
                            </template>

                            <template v-if="form.type === 'free_note'">
                                <div>
                                    <InputLabel for="free_content" value="Note Content" class="mb-1.5 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                    <textarea id="free_content" v-model="form.content" rows="10" class="block w-full rounded-xl border-none bg-gray-50 p-3 text-sm font-medium leading-relaxed text-gray-700 dark:bg-slate-950 dark:text-slate-300" placeholder="Write general notes, ideas, strategy drafts, or trading topics." required></textarea>
                                    <InputError class="mt-1" :message="form.errors.content" />
                                </div>
                            </template>
                        </div>

                        <div class="flex min-w-0 flex-col gap-3 border-t border-gray-100 pt-3 dark:border-slate-800 xl:border-l xl:border-t-0 xl:pl-4 xl:pt-0">
                            <div>
                                <div class="mb-1.5 flex items-center justify-between gap-3">
                                    <InputLabel value="Chart Screenshot" class="ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                    <button v-if="screenshotPreview" type="button" class="text-[10px] font-black uppercase tracking-widest text-indigo-600 transition hover:text-indigo-700 dark:text-indigo-300" @click="isScreenshotExpanded = true">
                                        Expand
                                    </button>
                                </div>

                                <div
                                    class="group relative aspect-[16/9] w-full cursor-pointer overflow-hidden rounded-2xl border border-dashed border-gray-200 bg-slate-950/5 text-center transition-all hover:border-indigo-300 hover:bg-slate-950/10 dark:border-slate-800 dark:bg-slate-950 dark:hover:border-indigo-500/40"
                                    @click="handleScreenshotCardClick"
                                >
                                    <input ref="fileInput" type="file" class="hidden" accept="image/*" @change="handleScreenshotChange" />

                                    <div v-if="!screenshotPreview" class="flex h-full flex-col items-center justify-center px-4">
                                        <div class="mb-2 flex h-10 w-10 items-center justify-center rounded-xl bg-white text-gray-400 shadow-sm transition-all duration-300 group-hover:scale-105 group-hover:text-indigo-500 dark:bg-slate-800 dark:text-slate-500">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2 1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                        </div>
                                        <p class="text-[11px] font-black uppercase tracking-widest text-gray-400 transition-colors group-hover:text-gray-600 dark:text-slate-500 dark:group-hover:text-slate-400">Upload Screenshot</p>
                                        <p class="mt-1 text-[10px] text-gray-400 dark:text-slate-600">Preview stays 16:9 and never stretches.</p>
                                    </div>

                                    <img v-else :src="screenshotPreview" class="h-full w-full object-contain p-1" />

                                    <div v-if="screenshotPreview" class="absolute inset-x-2 bottom-2 flex items-center justify-center gap-2 rounded-xl bg-black/55 p-1.5 opacity-0 backdrop-blur transition group-hover:opacity-100">
                                        <button type="button" class="rounded-lg bg-white px-2.5 py-1.5 text-[10px] font-black uppercase tracking-widest text-indigo-600 shadow-sm transition hover:bg-indigo-50" @click.stop="isScreenshotExpanded = true">
                                            View
                                        </button>
                                        <button type="button" class="rounded-lg bg-white px-2.5 py-1.5 text-[10px] font-black uppercase tracking-widest text-gray-700 shadow-sm transition hover:bg-gray-50" @click.stop="triggerScreenshotPicker">
                                            Replace
                                        </button>
                                        <button type="button" class="rounded-lg bg-rose-500 px-2.5 py-1.5 text-[10px] font-black uppercase tracking-widest text-white shadow transition hover:bg-rose-600" @click.stop="removeScreenshot">
                                            Remove
                                        </button>
                                    </div>
                                </div>
                                <InputError class="mt-1" :message="form.errors.screenshot" />
                            </div>

                            <div class="mt-auto grid grid-cols-2 gap-2">
                                <Link :href="route('journal.index')" class="inline-flex h-10 items-center justify-center rounded-xl border border-gray-200 bg-gray-50 px-4 text-xs font-bold uppercase tracking-widest text-gray-700 transition-colors hover:bg-white dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300 dark:hover:bg-slate-800">
                                    Cancel
                                </Link>
                                <PrimaryButton type="submit" class="h-10 justify-center rounded-xl px-4 text-xs font-bold" :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                    {{ form.processing ? 'Saving...' : 'Save' }}
                                </PrimaryButton>
                            </div>
                        </div>
                    </div>
                </section>

                <aside v-if="form.type === 'trade_review'" class="xl:sticky xl:top-24 xl:self-start">
                    <div class="rounded-[1.75rem] border border-gray-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <template v-if="hasSelectedTrade">
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">Trade Detail</p>
                                    <h3 class="mt-1 truncate text-xl font-black text-gray-900 dark:text-white">{{ selectedTrade.symbol }}</h3>
                                    <p class="mt-0.5 text-xs font-bold text-gray-400 dark:text-slate-500">#{{ selectedTrade.id }}</p>
                                </div>

                                <span class="shrink-0 rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-widest ring-1" :class="tradeDirectionClass">
                                    {{ formatDirection(selectedTrade.type) }}
                                </span>
                            </div>

                            <div class="mt-4 rounded-2xl bg-gray-50 p-3 dark:bg-slate-950/60">
                                <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500">Net PnL</p>
                                <p class="mt-1 text-2xl font-black" :class="pnlClass">{{ formatMoney(pnlValue) }}</p>
                            </div>

                            <div class="mt-3 divide-y divide-gray-100 dark:divide-slate-800">
                                <div v-for="row in tradeDetailRows" :key="row.label" class="flex items-center justify-between gap-4 py-2">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-gray-400 dark:text-slate-500">{{ row.label }}</span>
                                    <span class="text-right text-sm font-bold text-gray-800 dark:text-slate-200">{{ row.value }}</span>
                                </div>
                            </div>
                        </template>

                        <template v-else>
                            <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">Trade Detail</p>
                            <div class="mt-4 rounded-2xl border border-dashed border-gray-200 bg-gray-50 p-5 text-center dark:border-slate-800 dark:bg-slate-950/50">
                                <h3 class="text-sm font-black text-gray-900 dark:text-white">No trade selected</h3>
                                <p class="mt-2 text-xs leading-relaxed text-gray-500 dark:text-slate-400">
                                    Choose a closed trade from the dropdown. Only trade detail appears in this sidebar.
                                </p>
                            </div>
                        </template>
                    </div>
                </aside>
            </form>
        </div>

        <Teleport to="body">
            <div
                v-if="screenshotPreview && isScreenshotExpanded"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm"
                @click.self="closeScreenshotPreview"
            >
                <div class="relative max-h-[92vh] w-full max-w-6xl overflow-hidden rounded-3xl bg-white p-3 shadow-2xl dark:bg-slate-950">
                    <button
                        type="button"
                        class="absolute right-5 top-5 z-10 rounded-full bg-black/60 px-3 py-2 text-xs font-black uppercase tracking-widest text-white shadow-lg transition hover:bg-black/80"
                        @click="closeScreenshotPreview"
                    >
                        Close
                    </button>
                    <img :src="screenshotPreview" class="mx-auto max-h-[88vh] w-full rounded-2xl object-contain" />
                </div>
            </div>
        </Teleport>
    </AuthenticatedLayout>
</template>
