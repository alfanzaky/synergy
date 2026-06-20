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

const reviewSteps = [
    { number: '01', title: 'Link trade', description: 'Start from the actual closed trade.' },
    { number: '02', title: 'Check context', description: 'Record setup, session, and condition.' },
    { number: '03', title: 'Audit discipline', description: 'Compare execution with the plan.' },
    { number: '04', title: 'Extract lesson', description: 'Write what to repeat or avoid.' },
];

const isTitleManuallyEdited = ref(false);
const fileInput = ref(null);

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
            subtitle="Review the selected trade with context, discipline, mistakes, and lessons."
            :back-href="route('journal.index')"
            back-label="Back to Journal"
            :show-icon="true"
        />

        <div class="mt-6 space-y-6">
            <div class="grid grid-cols-1 gap-3 lg:grid-cols-3">
                <button
                    v-for="typeOpt in typeOptions"
                    :key="typeOpt.value"
                    type="button"
                    @click="form.type = typeOpt.value"
                    class="rounded-2xl border p-4 text-left transition-all"
                    :class="[
                        form.type === typeOpt.value
                            ? 'border-indigo-500 bg-indigo-50 shadow-sm ring-1 ring-indigo-100 dark:border-indigo-500/70 dark:bg-indigo-950/30 dark:ring-indigo-500/20'
                            : 'border-gray-200 bg-white hover:border-gray-300 hover:bg-gray-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700 dark:hover:bg-slate-800'
                    ]"
                >
                    <p class="text-xs font-black uppercase tracking-widest" :class="form.type === typeOpt.value ? 'text-indigo-600 dark:text-indigo-300' : 'text-gray-400 dark:text-slate-500'">
                        {{ typeOpt.label }}
                    </p>
                    <p class="mt-2 text-sm font-medium text-gray-600 dark:text-slate-300">
                        {{ typeOpt.description }}
                    </p>
                </button>
            </div>

            <form
                @submit.prevent="submit"
                class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_380px]"
            >
                <div class="space-y-6">
                    <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-4">
                            <div class="md:col-span-3">
                                <InputLabel for="title" value="Review Title" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                <TextInput
                                    id="title"
                                    v-model="form.title"
                                    type="text"
                                    class="mt-1 block h-14 w-full rounded-2xl border-none bg-gray-50 px-6 text-base font-bold text-gray-900 transition-all focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-white dark:focus:ring-indigo-500/10"
                                    placeholder="e.g. London Session Review - Gold Breakout"
                                    required
                                    autofocus
                                    @input="handleTitleInput"
                                />
                                <InputError class="mt-2" :message="form.errors.title" />
                            </div>

                            <div>
                                <InputLabel for="entry_date" value="Review Date" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                <TextInput
                                    id="entry_date"
                                    v-model="form.entry_date"
                                    type="date"
                                    class="mt-1 block h-14 w-full rounded-2xl border-none bg-gray-50 px-6 font-bold text-gray-900 transition-all focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-white dark:focus:ring-indigo-500/10"
                                    required
                                />
                                <InputError class="mt-2" :message="form.errors.entry_date" />
                            </div>
                        </div>
                    </section>

                    <template v-if="form.type === 'trade_review'">
                        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                <div>
                                    <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">1. Link Trade</p>
                                    <h2 class="mt-2 text-xl font-black text-gray-900 dark:text-white">Select the trade being reviewed</h2>
                                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-gray-500 dark:text-slate-400">
                                        The selected trade is pinned from the finished-trade action, then shown here with clean execution data.
                                    </p>
                                </div>

                                <span v-if="hasSelectedTrade" class="inline-flex rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-widest ring-1" :class="tradeDirectionClass">
                                    {{ formatDirection(selectedTrade.type) }}
                                </span>
                            </div>

                            <div class="mt-5">
                                <InputLabel for="trade_id" value="Linked Trade" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                <select
                                    id="trade_id"
                                    v-model="form.trade_id"
                                    class="mt-1 block h-14 w-full appearance-none rounded-2xl border-none bg-gray-50 px-6 font-bold text-gray-700 transition-all focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-slate-300 dark:focus:ring-indigo-500/10"
                                >
                                    <option :value="null">No trade selected</option>
                                    <option v-for="trade in trades" :key="trade.id" :value="trade.id">
                                        {{ tradeOptionLabel(trade) }}
                                    </option>
                                </select>
                                <InputError class="mt-2" :message="form.errors.trade_id" />
                            </div>

                            <div v-if="hasSelectedTrade" class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                                <div v-for="stat in selectedTradeStats" :key="stat.label" class="rounded-2xl bg-gray-50 p-4 dark:bg-slate-950/60">
                                    <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500">{{ stat.label }}</p>
                                    <p class="mt-2 text-lg font-black" :class="stat.class">{{ stat.value }}</p>
                                </div>
                            </div>

                            <div v-else class="mt-5 rounded-2xl border border-dashed border-gray-200 bg-gray-50 p-5 text-sm text-gray-500 dark:border-slate-800 dark:bg-slate-950/50 dark:text-slate-400">
                                Choose a closed trade so this review can use actual trade data.
                            </div>
                        </section>

                        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">2. Market Context</p>
                            <h2 class="mt-2 text-xl font-black text-gray-900 dark:text-white">Why did this setup deserve attention?</h2>

                            <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <InputLabel for="setup_type" value="Setup / Strategy" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                    <select id="setup_type" v-model="form.setup_type" class="mt-1 block h-14 w-full appearance-none rounded-2xl border-none bg-gray-50 px-6 font-bold text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                        <option value="">Select Strategy</option>
                                        <option v-for="opt in setupOptions" :key="opt" :value="opt">{{ opt }}</option>
                                    </select>
                                    <InputError class="mt-2" :message="form.errors.setup_type" />
                                </div>

                                <div>
                                    <InputLabel for="session" value="Trading Session" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                    <select id="session" v-model="form.session" class="mt-1 block h-14 w-full appearance-none rounded-2xl border-none bg-gray-50 px-6 font-bold text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                        <option value="">Select Session</option>
                                        <option v-for="opt in sessionOptions" :key="opt" :value="opt">{{ opt }}</option>
                                    </select>
                                    <InputError class="mt-2" :message="form.errors.session" />
                                </div>

                                <div>
                                    <InputLabel for="market_condition" value="Market Condition" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                    <select id="market_condition" v-model="form.market_condition" class="mt-1 block h-14 w-full appearance-none rounded-2xl border-none bg-gray-50 px-6 font-bold text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                        <option value="">Select Condition</option>
                                        <option v-for="opt in marketConditionOptions" :key="opt" :value="opt">{{ opt }}</option>
                                    </select>
                                    <InputError class="mt-2" :message="form.errors.market_condition" />
                                </div>
                            </div>
                        </section>

                        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">3. Execution Discipline</p>
                            <h2 class="mt-2 text-xl font-black text-gray-900 dark:text-white">Did the execution match the plan?</h2>

                            <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-3">
                                <div>
                                    <InputLabel value="Followed Trade Plan?" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                    <div class="flex gap-2">
                                        <button type="button" @click="form.followed_plan = true" class="h-12 flex-1 rounded-xl border text-xs font-bold transition-all" :class="form.followed_plan === true ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-transparent bg-gray-50 text-gray-700 dark:bg-slate-950 dark:text-slate-300'">Yes</button>
                                        <button type="button" @click="form.followed_plan = false" class="h-12 flex-1 rounded-xl border text-xs font-bold transition-all" :class="form.followed_plan === false ? 'border-rose-600 bg-rose-600 text-white' : 'border-transparent bg-gray-50 text-gray-700 dark:bg-slate-950 dark:text-slate-300'">No</button>
                                    </div>
                                    <InputError class="mt-2" :message="form.errors.followed_plan" />
                                </div>

                                <div>
                                    <InputLabel value="Respected Risk?" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                    <div class="flex gap-2">
                                        <button type="button" @click="form.respected_risk = true" class="h-12 flex-1 rounded-xl border text-xs font-bold transition-all" :class="form.respected_risk === true ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-transparent bg-gray-50 text-gray-700 dark:bg-slate-950 dark:text-slate-300'">Yes</button>
                                        <button type="button" @click="form.respected_risk = false" class="h-12 flex-1 rounded-xl border text-xs font-bold transition-all" :class="form.respected_risk === false ? 'border-rose-600 bg-rose-600 text-white' : 'border-transparent bg-gray-50 text-gray-700 dark:bg-slate-950 dark:text-slate-300'">No</button>
                                    </div>
                                    <InputError class="mt-2" :message="form.errors.respected_risk" />
                                </div>

                                <div>
                                    <InputLabel for="emotion" value="Predominant Emotion" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                    <select id="emotion" v-model="form.emotion" class="mt-1 block h-12 w-full appearance-none rounded-xl border-none bg-gray-50 px-4 font-bold text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                        <option value="">Select Emotion</option>
                                        <option v-for="opt in emotionOptions" :key="opt" :value="opt">{{ opt }}</option>
                                    </select>
                                    <InputError class="mt-2" :message="form.errors.emotion" />
                                </div>
                            </div>

                            <div class="mt-5">
                                <InputLabel value="Discipline Score" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                <div class="flex flex-wrap gap-1.5">
                                    <button
                                        v-for="score in 10"
                                        :key="score"
                                        type="button"
                                        @click="form.discipline_score = score"
                                        class="h-10 w-10 rounded-xl border text-xs font-bold transition-all"
                                        :class="form.discipline_score === score ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-transparent bg-gray-50 text-gray-700 hover:bg-gray-100 dark:bg-slate-950 dark:text-slate-300 dark:hover:bg-slate-800'"
                                    >
                                        {{ score }}
                                    </button>
                                </div>
                                <InputError class="mt-2" :message="form.errors.discipline_score" />
                            </div>
                        </section>

                        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">4. Mistakes & Lesson</p>
                            <h2 class="mt-2 text-xl font-black text-gray-900 dark:text-white">What should change after this trade?</h2>

                            <div class="mt-5">
                                <InputLabel value="Mistake Tags" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                <div class="flex flex-wrap gap-2">
                                    <button
                                        v-for="mistakeOpt in mistakeOptions"
                                        :key="mistakeOpt"
                                        type="button"
                                        @click="toggleMistakeTag(mistakeOpt)"
                                        class="h-8 rounded-lg border px-3 text-xs font-bold transition-all"
                                        :class="form.mistake_tags.includes(mistakeOpt) ? 'border-rose-200 bg-rose-50 text-rose-600 dark:border-rose-800 dark:bg-rose-950/20 dark:text-rose-400' : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800'"
                                    >
                                        {{ mistakeOpt }}
                                    </button>
                                </div>
                                <InputError class="mt-2" :message="form.errors.mistake_tags" />
                            </div>

                            <div class="mt-5">
                                <InputLabel for="lesson" value="Trading Lesson" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                <textarea id="lesson" v-model="form.lesson" rows="3" class="mt-1 block w-full rounded-2xl border-none bg-gray-50 p-4 text-sm font-medium leading-relaxed text-gray-700 focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-slate-300 dark:focus:ring-indigo-500/10" placeholder="One clear lesson from this trade."></textarea>
                                <InputError class="mt-2" :message="form.errors.lesson" />
                            </div>

                            <div class="mt-5">
                                <InputLabel for="content" value="Detailed Review Notes" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                <textarea id="content" v-model="form.content" rows="5" class="mt-1 block w-full rounded-2xl border-none bg-gray-50 p-4 text-sm font-medium leading-relaxed text-gray-700 focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-slate-300 dark:focus:ring-indigo-500/10" placeholder="Write setup context, entry confirmation, execution quality, mistake, and next improvement." required></textarea>
                                <InputError class="mt-2" :message="form.errors.content" />
                            </div>
                        </section>
                    </template>

                    <section v-if="form.type === 'daily_note'" class="space-y-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">Daily Review</p>
                            <h2 class="mt-2 text-xl font-black text-gray-900 dark:text-white">Summarize the whole trading day</h2>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <InputLabel for="daily_session" value="Trading Session" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                <select id="daily_session" v-model="form.session" class="mt-1 block h-14 w-full rounded-2xl border-none bg-gray-50 px-6 font-bold text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                    <option value="">Select Session</option>
                                    <option v-for="opt in sessionOptions" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                            </div>

                            <div>
                                <InputLabel for="market_bias" value="Market Bias" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                <select id="market_bias" v-model="form.market_bias" class="mt-1 block h-14 w-full rounded-2xl border-none bg-gray-50 px-6 font-bold text-gray-700 dark:bg-slate-950 dark:text-slate-300">
                                    <option value="">Select Bias</option>
                                    <option v-for="opt in marketBiasOptions" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <InputLabel for="total_trades" value="Total Trades Logged" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                <TextInput id="total_trades" v-model="form.total_trades" type="text" inputmode="numeric" class="mt-1 block h-14 w-full rounded-2xl border-none bg-gray-50 px-6 font-bold text-gray-900 dark:bg-slate-950 dark:text-white" placeholder="e.g. 3" />
                                <InputError class="mt-2" :message="form.errors.total_trades" />
                            </div>

                            <div>
                                <InputLabel for="net_pnl" value="Net PnL ($)" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                                <TextInput id="net_pnl" v-model="form.net_pnl" type="text" inputmode="decimal" class="mt-1 block h-14 w-full rounded-2xl border-none bg-gray-50 px-6 font-bold text-gray-900 dark:bg-slate-950 dark:text-white" placeholder="e.g. 150.00 or -50.25" />
                                <InputError class="mt-2" :message="form.errors.net_pnl" />
                            </div>
                        </div>

                        <div>
                            <InputLabel for="trading_plan" value="Trading Plan" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                            <textarea id="trading_plan" v-model="form.trading_plan" rows="3" class="mt-1 block w-full rounded-2xl border-none bg-gray-50 p-4 text-sm font-medium leading-relaxed text-gray-700 dark:bg-slate-950 dark:text-slate-300" placeholder="What was the plan before taking trades today?"></textarea>
                            <InputError class="mt-2" :message="form.errors.trading_plan" />
                        </div>

                        <div>
                            <InputLabel for="tomorrow_focus" value="Tomorrow's Focus" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                            <textarea id="tomorrow_focus" v-model="form.tomorrow_focus" rows="3" class="mt-1 block w-full rounded-2xl border-none bg-gray-50 p-4 text-sm font-medium leading-relaxed text-gray-700 dark:bg-slate-950 dark:text-slate-300" placeholder="What is the main adjustment for the next session?"></textarea>
                            <InputError class="mt-2" :message="form.errors.tomorrow_focus" />
                        </div>

                        <div>
                            <InputLabel for="daily_content" value="Daily Review / Notes" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                            <textarea id="daily_content" v-model="form.content" rows="5" class="mt-1 block w-full rounded-2xl border-none bg-gray-50 p-4 text-sm font-medium leading-relaxed text-gray-700 dark:bg-slate-950 dark:text-slate-300" placeholder="General summary of the day's trades, emotions, or market behavior." required></textarea>
                            <InputError class="mt-2" :message="form.errors.content" />
                        </div>
                    </section>

                    <section v-if="form.type === 'free_note'" class="space-y-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">Free Note</p>
                            <h2 class="mt-2 text-xl font-black text-gray-900 dark:text-white">Write a flexible trading note</h2>
                        </div>

                        <div>
                            <InputLabel for="free_content" value="Note Content" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                            <textarea id="free_content" v-model="form.content" rows="12" class="mt-1 block w-full rounded-2xl border-none bg-gray-50 p-4 text-sm font-medium leading-relaxed text-gray-700 dark:bg-slate-950 dark:text-slate-300" placeholder="Write general notes, ideas, strategy drafts, or trading topics." required></textarea>
                            <InputError class="mt-2" :message="form.errors.content" />
                        </div>
                    </section>
                </div>

                <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
                    <div v-if="form.type === 'trade_review'" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <template v-if="hasSelectedTrade">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-widest text-indigo-600 dark:text-indigo-400">Selected Trade</p>
                                    <h3 class="mt-2 text-xl font-black text-gray-900 dark:text-white">{{ selectedTrade.symbol }}</h3>
                                    <p class="mt-1 text-xs font-bold text-gray-400 dark:text-slate-500">#{{ selectedTrade.id }}</p>
                                </div>

                                <span class="rounded-full px-3 py-1 text-[10px] font-black uppercase tracking-widest ring-1" :class="tradeDirectionClass">
                                    {{ formatDirection(selectedTrade.type) }}
                                </span>
                            </div>

                            <div class="mt-5 rounded-2xl bg-gray-50 p-4 dark:bg-slate-950/60">
                                <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500">Net PnL</p>
                                <p class="mt-1 text-2xl font-black" :class="pnlClass">{{ formatMoney(pnlValue) }}</p>
                            </div>

                            <div class="mt-5 divide-y divide-gray-100 dark:divide-slate-800">
                                <div v-for="row in tradeDetailRows" :key="row.label" class="flex items-center justify-between gap-4 py-3">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400 dark:text-slate-500">{{ row.label }}</span>
                                    <span class="text-right text-sm font-bold text-gray-800 dark:text-slate-200">{{ row.value }}</span>
                                </div>
                            </div>
                        </template>

                        <template v-else>
                            <p class="text-xs font-bold uppercase tracking-widest text-indigo-600 dark:text-indigo-400">Selected Trade</p>
                            <div class="mt-4 rounded-2xl border border-dashed border-gray-200 bg-gray-50 p-5 text-center dark:border-slate-800 dark:bg-slate-950/50">
                                <h3 class="text-sm font-black text-gray-900 dark:text-white">No trade selected</h3>
                                <p class="mt-2 text-xs leading-relaxed text-gray-500 dark:text-slate-400">
                                    Choose a closed trade from the dropdown. The selected trade detail will appear here.
                                </p>
                            </div>
                        </template>
                    </div>

                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">Review Flow</h3>
                        <div class="mt-4 space-y-3">
                            <div v-for="step in reviewSteps" :key="step.number" class="flex gap-3 rounded-2xl bg-gray-50 p-3 dark:bg-slate-950/60">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white text-[10px] font-black text-indigo-600 shadow-sm dark:bg-slate-900 dark:text-indigo-300">
                                    {{ step.number }}
                                </div>
                                <div>
                                    <p class="text-sm font-black text-gray-900 dark:text-white">{{ step.title }}</p>
                                    <p class="mt-1 text-xs leading-relaxed text-gray-500 dark:text-slate-400">{{ step.description }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">Chart Screenshot</h3>
                        <p class="mt-1 text-xs text-gray-500 dark:text-slate-400">Attach chart context for this review.</p>

                        <div
                            class="group relative mt-4 cursor-pointer rounded-2xl border-2 border-dashed border-gray-200 bg-gray-50/50 p-4 text-center transition-all hover:border-indigo-300 hover:bg-white dark:border-slate-800 dark:bg-slate-950/30 dark:hover:border-indigo-500/30 dark:hover:bg-slate-900"
                            @click="fileInput?.click()"
                        >
                            <input ref="fileInput" type="file" class="hidden" accept="image/*" @change="handleScreenshotChange" />

                            <div v-if="!screenshotPreview" class="flex flex-col items-center justify-center py-4">
                                <div class="mb-2 flex h-10 w-10 items-center justify-center rounded-xl bg-white text-gray-400 shadow-sm transition-all duration-300 group-hover:scale-105 group-hover:text-indigo-500 dark:bg-slate-800 dark:text-slate-500">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2 1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <p class="text-[11px] font-bold uppercase tracking-widest text-gray-400 transition-colors group-hover:text-gray-600 dark:text-slate-500 dark:group-hover:text-slate-400">Upload Chart Screenshot</p>
                                <p class="mt-0.5 text-[9px] text-gray-300 dark:text-slate-600">PNG/JPG up to 5MB</p>
                            </div>

                            <div v-else class="relative mx-auto inline-block max-w-full">
                                <img :src="screenshotPreview" class="max-h-[220px] rounded-xl object-contain shadow-lg" />
                                <button type="button" class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full bg-rose-500 text-white shadow transition-colors hover:bg-rose-600" @click.stop="clearScreenshot">
                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <InputError class="mt-2" :message="form.errors.screenshot" />
                    </div>

                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-col gap-3">
                            <PrimaryButton type="submit" class="h-11 w-full justify-center rounded-xl text-xs font-bold" :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                                {{ form.processing ? 'Saving...' : 'Save Review' }}
                            </PrimaryButton>

                            <Link :href="route('journal.index')" class="inline-flex h-11 w-full items-center justify-center rounded-xl border border-gray-200 text-xs font-bold uppercase tracking-widest text-gray-700 transition-colors hover:bg-gray-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                Cancel
                            </Link>
                        </div>
                    </div>
                </aside>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
