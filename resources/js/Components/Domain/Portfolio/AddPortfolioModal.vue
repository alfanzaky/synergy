<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '@/Components/Common/Modal.vue';
import {
    AlertTriangle,
    CheckCircle2,
    Clock3,
    Coins,
    Globe,
    Plus,
    Wallet,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close']);

const timezoneOptions = Array.from({ length: 27 }, (_, i) => i - 12);

const portfolioForm = useForm({
    name: '',
    currency: 'USD',
    initial_balance: 0,
    broker_timezone_mode: 'fixed_offset',
    broker_timezone: 0,
    broker_timezone_offset: 0,
});

const isNewYorkCloseMode = computed(() => portfolioForm.broker_timezone_mode === 'new_york_close');

const selectedOffsetLabel = computed(() => {
    if (isNewYorkCloseMode.value) {
        return 'UTC+2 / UTC+3';
    }

    const offset = Number(portfolioForm.broker_timezone_offset ?? 0);

    if (offset === 0) {
        return 'UTC+0';
    }

    return offset > 0 ? `UTC+${offset}` : `UTC${offset}`;
});

const selectedBrokerModeTitle = computed(() => {
    return isNewYorkCloseMode.value
        ? 'New York Close / DST-aware'
        : 'Fixed UTC Offset';
});

const selectedBrokerModeHelp = computed(() => {
    if (isNewYorkCloseMode.value) {
        return 'Automatically uses UTC+2 during New York standard time and UTC+3 during New York daylight saving time.';
    }

    return 'Use a fixed UTC offset when your broker server time does not change during daylight saving time.';
});

const selectedBrokerModeWarning = computed(() => {
    if (isNewYorkCloseMode.value) {
        return 'Recommended for Vantage and other brokers whose daily candles close at 5 PM New York time.';
    }

    return 'Recommended for brokers with stable server time, such as always UTC+0, UTC+2, or UTC+3.';
});

const setBrokerMode = (mode) => {
    portfolioForm.broker_timezone_mode = mode;

    if (mode === 'new_york_close') {
        portfolioForm.broker_timezone = 2;
        portfolioForm.broker_timezone_offset = 2;
    }
};

const closeModal = () => {
    emit('close');

    setTimeout(() => {
        portfolioForm.reset();
        portfolioForm.clearErrors();
    }, 200);
};

const submitPortfolio = () => {
    const resolvedOffset = isNewYorkCloseMode.value
        ? 2
        : Number(portfolioForm.broker_timezone_offset ?? 0);

    portfolioForm.broker_timezone = resolvedOffset;
    portfolioForm.broker_timezone_offset = resolvedOffset;

    portfolioForm.post(route('portfolios.store'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
    });
};
</script>

<template>
    <Modal
        :show="show"
        maxWidth="4xl"
        @close="closeModal"
    >
        <form
            class="flex max-h-[86vh] flex-col overflow-hidden"
            @submit.prevent="submitPortfolio"
        >
            <div class="shrink-0 border-b border-gray-100 bg-gradient-to-br from-white via-gray-50 to-indigo-50/40 px-6 py-5 dark:border-slate-800 dark:from-slate-900 dark:via-slate-900 dark:to-indigo-950/20">
                <div class="flex items-start justify-between gap-5">
                    <div>
                        <div class="flex items-center gap-3">
                            <div class="rounded-2xl bg-indigo-600 p-3 text-white shadow-lg shadow-indigo-200 dark:shadow-none">
                                <Plus class="h-5 w-5" />
                            </div>

                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-[0.24em] text-indigo-500 dark:text-indigo-400">
                                    Portfolio Setup
                                </p>

                                <h2 class="mt-1 text-xl font-black tracking-tight text-gray-950 dark:text-white">
                                    New Portfolio
                                </h2>
                            </div>
                        </div>

                        <p class="mt-4 max-w-xl text-sm leading-6 text-gray-500 dark:text-slate-400">
                            Create a portfolio for one trading account. Set the broker time profile before importing history so analytics stay accurate from day one.
                        </p>
                    </div>

                    <button
                        type="button"
                        class="rounded-2xl p-2 text-gray-400 transition hover:bg-white hover:text-gray-700 dark:hover:bg-slate-800 dark:hover:text-white"
                        @click="closeModal"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto px-6 py-6">
                <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_300px]">
                    <div class="space-y-6">
                        <section class="rounded-2xl border border-gray-100 bg-gray-50/70 p-5 dark:border-slate-800 dark:bg-slate-950/40">
                            <div class="mb-5 flex items-center gap-3">
                                <div class="rounded-xl bg-white p-2 text-gray-500 shadow-sm dark:bg-slate-900 dark:text-slate-300">
                                    <Wallet class="h-4 w-4" />
                                </div>

                                <div>
                                    <h3 class="text-sm font-black text-gray-950 dark:text-white">
                                        Account Details
                                    </h3>

                                    <p class="text-xs font-medium text-gray-400 dark:text-slate-500">
                                        Basic identity and balance baseline.
                                    </p>
                                </div>
                            </div>

                            <div class="space-y-5">
                                <div>
                                    <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">
                                        Portfolio Name
                                    </label>

                                    <input
                                        v-model="portfolioForm.name"
                                        type="text"
                                        class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold text-gray-900 transition-all placeholder:text-gray-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-800 dark:bg-slate-950 dark:text-white dark:placeholder:text-slate-600"
                                        placeholder="e.g., Vantage Main MT5"
                                        required
                                    />

                                    <p
                                        v-if="portfolioForm.errors.name"
                                        class="mt-2 text-xs font-bold text-rose-500"
                                    >
                                        {{ portfolioForm.errors.name }}
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                                    <div>
                                        <label class="mb-2 flex items-center gap-2 text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">
                                            <Coins class="h-3 w-3 text-indigo-500" />
                                            Currency
                                        </label>

                                        <select
                                            v-model="portfolioForm.currency"
                                            class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold text-gray-900 transition-all focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-800 dark:bg-slate-950 dark:text-white"
                                        >
                                            <option value="USD">USD - US Dollar</option>
                                            <option value="IDR">IDR - Rupiah</option>
                                            <option value="EUR">EUR - Euro</option>
                                            <option value="GBP">GBP - Pound</option>
                                        </select>

                                        <p
                                            v-if="portfolioForm.errors.currency"
                                            class="mt-2 text-xs font-bold text-rose-500"
                                        >
                                            {{ portfolioForm.errors.currency }}
                                        </p>
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">
                                            Initial Balance
                                        </label>

                                        <input
                                            v-model="portfolioForm.initial_balance"
                                            type="text"
                                            inputmode="decimal"
                                            step="0.01"
                                            class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 font-mono text-sm font-semibold text-gray-900 transition-all focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-800 dark:bg-slate-950 dark:text-white"
                                            required
                                        />

                                        <p
                                            v-if="portfolioForm.errors.initial_balance"
                                            class="mt-2 text-xs font-bold text-rose-500"
                                        >
                                            {{ portfolioForm.errors.initial_balance }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="rounded-2xl border border-gray-100 bg-gray-50/70 p-5 dark:border-slate-800 dark:bg-slate-950/40">
                            <div class="mb-5 flex items-start gap-3">
                                <div class="rounded-xl bg-white p-2 text-indigo-500 shadow-sm dark:bg-slate-900 dark:text-indigo-400">
                                    <Globe class="h-4 w-4" />
                                </div>

                                <div>
                                    <h3 class="text-sm font-black text-gray-950 dark:text-white">
                                        Broker Time Profile
                                    </h3>

                                    <p class="text-xs font-medium text-gray-400 dark:text-slate-500">
                                        Pick the mode that matches this broker’s MT5 server time.
                                    </p>
                                </div>
                            </div>

                            <div class="grid gap-4 md:grid-cols-2">
                                <button
                                    type="button"
                                    class="rounded-2xl border p-4 text-left transition-all"
                                    :class="portfolioForm.broker_timezone_mode === 'fixed_offset'
                                        ? 'border-indigo-300 bg-indigo-50 shadow-sm dark:border-indigo-700/70 dark:bg-indigo-950/30'
                                        : 'border-gray-200 bg-white hover:border-indigo-200 hover:bg-indigo-50/40 dark:border-slate-800 dark:bg-slate-950 dark:hover:border-indigo-900 dark:hover:bg-indigo-950/20'"
                                    @click="setBrokerMode('fixed_offset')"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-black text-gray-950 dark:text-white">
                                                Fixed UTC Offset
                                            </p>

                                            <p class="mt-2 text-xs leading-5 text-gray-500 dark:text-slate-400">
                                                For brokers whose server time stays on one UTC offset.
                                            </p>
                                        </div>

                                        <CheckCircle2
                                            v-if="portfolioForm.broker_timezone_mode === 'fixed_offset'"
                                            class="h-5 w-5 shrink-0 text-indigo-500"
                                        />
                                    </div>
                                </button>

                                <button
                                    type="button"
                                    class="rounded-2xl border p-4 text-left transition-all"
                                    :class="portfolioForm.broker_timezone_mode === 'new_york_close'
                                        ? 'border-indigo-300 bg-indigo-50 shadow-sm dark:border-indigo-700/70 dark:bg-indigo-950/30'
                                        : 'border-gray-200 bg-white hover:border-indigo-200 hover:bg-indigo-50/40 dark:border-slate-800 dark:bg-slate-950 dark:hover:border-indigo-900 dark:hover:bg-indigo-950/20'"
                                    @click="setBrokerMode('new_york_close')"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-black text-gray-950 dark:text-white">
                                                New York Close
                                            </p>

                                            <p class="mt-2 text-xs leading-5 text-gray-500 dark:text-slate-400">
                                                Uses UTC+2 / UTC+3 automatically based on New York DST.
                                            </p>
                                        </div>

                                        <CheckCircle2
                                            v-if="portfolioForm.broker_timezone_mode === 'new_york_close'"
                                            class="h-5 w-5 shrink-0 text-indigo-500"
                                        />
                                    </div>
                                </button>
                            </div>

                            <div
                                v-if="!isNewYorkCloseMode"
                                class="mt-5 max-w-sm"
                            >
                                <label class="mb-2 block text-[10px] font-bold uppercase tracking-widest text-gray-400 dark:text-slate-500">
                                    Fixed UTC Offset
                                </label>

                                <select
                                    v-model="portfolioForm.broker_timezone_offset"
                                    class="w-full rounded-2xl border-gray-200 bg-white px-4 py-3 text-sm font-semibold text-gray-900 transition-all focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-800 dark:bg-slate-950 dark:text-white"
                                >
                                    <option
                                        v-for="tz in timezoneOptions"
                                        :key="tz"
                                        :value="tz"
                                    >
                                        UTC {{ tz >= 0 ? '+' : '' }}{{ tz }}:00
                                    </option>
                                </select>

                                <p
                                    v-if="portfolioForm.errors.broker_timezone_offset"
                                    class="mt-2 text-xs font-bold text-rose-500"
                                >
                                    {{ portfolioForm.errors.broker_timezone_offset }}
                                </p>
                            </div>

                            <div class="mt-5 rounded-2xl border border-indigo-100 bg-indigo-50/60 p-4 dark:border-indigo-900/40 dark:bg-indigo-950/20">
                                <div class="flex gap-3">
                                    <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-indigo-500 dark:text-indigo-400" />

                                    <div>
                                        <p class="text-xs font-bold leading-5 text-indigo-700 dark:text-indigo-300">
                                            {{ selectedBrokerModeHelp }}
                                        </p>

                                        <p class="mt-2 text-xs font-medium leading-5 text-indigo-600/80 dark:text-indigo-300/70">
                                            {{ selectedBrokerModeWarning }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <p
                                v-if="portfolioForm.errors.broker_timezone_mode"
                                class="mt-2 text-xs font-bold text-rose-500"
                            >
                                {{ portfolioForm.errors.broker_timezone_mode }}
                            </p>

                            <p
                                v-if="portfolioForm.errors.broker_timezone"
                                class="mt-2 text-xs font-bold text-rose-500"
                            >
                                {{ portfolioForm.errors.broker_timezone }}
                            </p>
                        </section>
                    </div>

                    <aside class="space-y-4">
                        <div class="rounded-2xl border border-gray-100 bg-gray-50/70 p-5 dark:border-slate-800 dark:bg-slate-950/40">
                            <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-gray-400 dark:text-slate-500">
                                Setup Summary
                            </p>

                            <div class="mt-4 space-y-3">
                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">
                                        Name
                                    </span>

                                    <span class="truncate text-right text-xs font-black text-gray-950 dark:text-white">
                                        {{ portfolioForm.name || 'Untitled' }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">
                                        Currency
                                    </span>

                                    <span class="text-xs font-black text-gray-950 dark:text-white">
                                        {{ portfolioForm.currency }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">
                                        Balance
                                    </span>

                                    <span class="font-mono text-xs font-black text-gray-950 dark:text-white">
                                        {{ portfolioForm.initial_balance || 0 }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">
                                        Time Mode
                                    </span>

                                    <span class="text-right text-xs font-black text-gray-950 dark:text-white">
                                        {{ selectedBrokerModeTitle }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-xs font-semibold text-gray-500 dark:text-slate-400">
                                        Offset
                                    </span>

                                    <span class="text-xs font-black text-indigo-600 dark:text-indigo-400">
                                        {{ selectedOffsetLabel }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-amber-100 bg-amber-50/70 p-5 dark:border-amber-900/40 dark:bg-amber-950/20">
                            <div class="flex gap-3">
                                <Clock3 class="mt-0.5 h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />

                                <div>
                                    <p class="text-xs font-black text-amber-900 dark:text-amber-200">
                                        Set this before sync.
                                    </p>

                                    <p class="mt-2 text-xs font-medium leading-5 text-amber-800/80 dark:text-amber-200/70">
                                        Wrong broker time profile can shift trades into the wrong day and distort Daily PnL or Time Metrics.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>

            <div class="shrink-0 border-t border-gray-100 bg-gray-50 px-6 py-5 dark:border-slate-800 dark:bg-slate-950/60">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs font-medium text-gray-400 dark:text-slate-500">
                        Portfolio can be edited later from Portfolio Settings.
                    </p>

                    <div class="flex gap-3">
                        <button
                            type="button"
                            class="rounded-2xl bg-white px-6 py-3 text-[10px] font-black uppercase tracking-widest text-gray-500 transition-all hover:bg-gray-100 dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700"
                            @click="closeModal"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            :disabled="portfolioForm.processing"
                            class="inline-flex items-center justify-center gap-2 rounded-2xl bg-indigo-600 px-7 py-3 text-[10px] font-black uppercase tracking-widest text-white shadow-lg shadow-indigo-200 transition-all hover:bg-indigo-700 disabled:opacity-50 dark:shadow-none"
                        >
                            <span
                                v-if="portfolioForm.processing"
                                class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"
                            />

                            <Plus
                                v-else
                                class="h-4 w-4"
                            />

                            Create Portfolio
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </Modal>
</template>