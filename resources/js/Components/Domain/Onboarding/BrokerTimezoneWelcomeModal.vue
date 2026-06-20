<script setup>
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    CalendarClock,
    CheckCircle2,
    Clock3,
    Globe,
    Settings2,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    portfolio: {
        type: Object,
        default: null,
    },
    portfolioName: {
        type: String,
        default: '',
    },
    brokerTimezone: {
        type: [Number, String],
        default: null,
    },
    brokerTimezoneMode: {
        type: String,
        default: '',
    },
    brokerTimezoneOffset: {
        type: [Number, String],
        default: null,
    },
});

const emit = defineEmits(['close']);

const resolvedPortfolioName = computed(() => {
    return props.portfolioName
        || props.portfolio?.name
        || 'Default Portfolio';
});

const resolvedBrokerTimezoneMode = computed(() => {
    return props.brokerTimezoneMode
        || props.portfolio?.broker_timezone_mode
        || 'fixed_offset';
});

const resolvedBrokerTimezoneOffset = computed(() => {
    const value = props.brokerTimezoneOffset
        ?? props.brokerTimezone
        ?? props.portfolio?.broker_timezone_offset
        ?? props.portfolio?.broker_timezone
        ?? 0;

    const number = Number(value);

    return Number.isFinite(number) ? number : 0;
});

const isNewYorkCloseMode = computed(() => resolvedBrokerTimezoneMode.value === 'new_york_close');

const profileLabel = computed(() => {
    return isNewYorkCloseMode.value
        ? 'New York Close / DST-aware'
        : 'Fixed UTC Offset';
});

const timezoneLabel = computed(() => {
    if (isNewYorkCloseMode.value) {
        return 'UTC+2 / UTC+3';
    }

    const value = resolvedBrokerTimezoneOffset.value;

    if (value === 0) {
        return 'UTC+0';
    }

    return value > 0 ? `UTC+${value}` : `UTC${value}`;
});

const needsAttention = computed(() => {
    return !isNewYorkCloseMode.value && resolvedBrokerTimezoneOffset.value === 0;
});

const headline = computed(() => {
    if (isNewYorkCloseMode.value) {
        return 'DST-aware broker time is already enabled.';
    }

    if (resolvedBrokerTimezoneOffset.value === 0) {
        return 'Your portfolio is still using Fixed UTC+0.';
    }

    return `Your portfolio is using Fixed ${timezoneLabel.value}.`;
});

const goToPortfolioSettings = () => {
    emit('close');

    router.visit(route('portfolios.index'));
};
</script>

<template>
    <Teleport to="body">
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 px-4 py-6 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-labelledby="broker-timezone-welcome-title"
            @click.self="emit('close')"
        >
            <div class="flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-2xl shadow-slate-950/20 dark:border-slate-800 dark:bg-slate-950">
                <div class="border-b border-slate-200 bg-white px-6 py-5 dark:border-slate-800 dark:bg-slate-950 sm:px-7">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200">
                                <CalendarClock class="h-5 w-5" />
                            </div>

                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">
                                    Broker Time Setup
                                </p>

                                <h2
                                    id="broker-timezone-welcome-title"
                                    class="mt-1 text-2xl font-black tracking-tight text-slate-950 dark:text-white sm:text-3xl"
                                >
                                    Set broker time before syncing MT5
                                </h2>

                                <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-600 dark:text-slate-300">
                                    Ultrader needs your broker server time so trade history, daily PnL, sessions, and journal dates line up with what you see in MT5.
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="rounded-2xl p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-900 dark:hover:text-slate-200"
                            aria-label="Close broker time profile welcome modal"
                            @click="emit('close')"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>
                </div>

                <div class="overflow-y-auto px-6 py-6 sm:px-7">
                    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_300px]">
                        <main class="space-y-5">
                            <section
                                class="rounded-3xl border p-5"
                                :class="needsAttention
                                    ? 'border-amber-200 bg-amber-50/70 dark:border-amber-500/30 dark:bg-amber-500/10'
                                    : 'border-emerald-200 bg-emerald-50/60 dark:border-emerald-500/30 dark:bg-emerald-500/10'"
                            >
                                <div class="flex gap-4">
                                    <div
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl"
                                        :class="needsAttention
                                            ? 'bg-amber-100 text-amber-700 dark:bg-amber-400/15 dark:text-amber-200'
                                            : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-200'"
                                    >
                                        <AlertTriangle v-if="needsAttention" class="h-5 w-5" />
                                        <CheckCircle2 v-else class="h-5 w-5" />
                                    </div>

                                    <div>
                                        <p
                                            class="text-sm font-black"
                                            :class="needsAttention
                                                ? 'text-amber-950 dark:text-amber-100'
                                                : 'text-emerald-950 dark:text-emerald-100'"
                                        >
                                            {{ headline }}
                                        </p>

                                        <p
                                            class="mt-2 text-sm leading-6"
                                            :class="needsAttention
                                                ? 'text-amber-800 dark:text-amber-100/80'
                                                : 'text-emerald-800 dark:text-emerald-100/80'"
                                        >
                                            If this does not match your MT5 server, imported trades can appear on the wrong day or session. Then the analytics will look suspiciously wrong, which is not a trading edge.
                                        </p>
                                    </div>
                                </div>
                            </section>

                            <section class="grid gap-3 md:grid-cols-3">
                                <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900/50">
                                    <Clock3 class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                                    <h3 class="mt-3 text-sm font-black text-slate-950 dark:text-white">
                                        Daily PnL
                                    </h3>
                                    <p class="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">
                                        Closed trades stay on the correct broker day.
                                    </p>
                                </div>

                                <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900/50">
                                    <Globe class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                                    <h3 class="mt-3 text-sm font-black text-slate-950 dark:text-white">
                                        Sessions
                                    </h3>
                                    <p class="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">
                                        London, New York, and rollover metrics become readable.
                                    </p>
                                </div>

                                <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900/50">
                                    <Settings2 class="h-4 w-4 text-slate-500 dark:text-slate-400" />
                                    <h3 class="mt-3 text-sm font-black text-slate-950 dark:text-white">
                                        Journal
                                    </h3>
                                    <p class="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400">
                                        Reviews group by the day you actually traded.
                                    </p>
                                </div>
                            </section>

                            <section class="rounded-3xl border border-slate-200 bg-slate-50/60 p-5 dark:border-slate-800 dark:bg-slate-900/40">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-400 dark:text-slate-500">
                                            Choose the correct profile
                                        </p>
                                        <h3 class="mt-1 text-base font-black text-slate-950 dark:text-white">
                                            Match Ultrader with your MT5 server time
                                        </h3>
                                    </div>
                                </div>

                                <div class="mt-5 grid gap-4 md:grid-cols-2">
                                    <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950/50">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-9 w-9 items-center justify-center rounded-2xl bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                <Clock3 class="h-4 w-4" />
                                            </div>
                                            <div>
                                                <h4 class="text-sm font-black text-slate-950 dark:text-white">
                                                    Fixed UTC Offset
                                                </h4>
                                                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                                    UTC+0, UTC+2, UTC+3, etc.
                                                </p>
                                            </div>
                                        </div>

                                        <p class="mt-3 text-sm leading-6 text-slate-600 dark:text-slate-300">
                                            Use this when your broker server keeps the same offset all year.
                                        </p>
                                    </div>

                                    <div class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950/50">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-9 w-9 items-center justify-center rounded-2xl bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                <Globe class="h-4 w-4" />
                                            </div>
                                            <div>
                                                <h4 class="text-sm font-black text-slate-950 dark:text-white">
                                                    New York Close
                                                </h4>
                                                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                                    DST-aware UTC+2 / UTC+3
                                                </p>
                                            </div>
                                        </div>

                                        <p class="mt-3 text-sm leading-6 text-slate-600 dark:text-slate-300">
                                            Use this when the broker follows the 5 PM New York market close.
                                        </p>
                                    </div>
                                </div>
                            </section>
                        </main>

                        <aside class="space-y-4">
                            <section class="rounded-3xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900/50">
                                <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-400 dark:text-slate-500">
                                    Current Portfolio
                                </p>

                                <div class="mt-5 space-y-4">
                                    <div>
                                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                            Portfolio
                                        </p>
                                        <p class="mt-1 truncate text-sm font-black text-slate-950 dark:text-white">
                                            {{ resolvedPortfolioName }}
                                        </p>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3">
                                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950/50">
                                            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">
                                                Mode
                                            </p>
                                            <p class="mt-2 text-xs font-black leading-5 text-slate-900 dark:text-white">
                                                {{ profileLabel }}
                                            </p>
                                        </div>

                                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950/50">
                                            <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">
                                                Offset
                                            </p>
                                            <p class="mt-2 text-sm font-black text-slate-900 dark:text-white">
                                                {{ timezoneLabel }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section class="rounded-3xl border border-slate-200 bg-slate-50/70 p-5 dark:border-slate-800 dark:bg-slate-900/40">
                                <p class="text-sm font-black text-slate-950 dark:text-white">
                                    Simple setup flow
                                </p>

                                <div class="mt-4 space-y-3">
                                    <div class="flex gap-3 text-sm leading-6 text-slate-600 dark:text-slate-300">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white text-xs font-black text-slate-700 ring-1 ring-slate-200 dark:bg-slate-950 dark:text-slate-200 dark:ring-slate-800">1</span>
                                        Check MT5 server time.
                                    </div>
                                    <div class="flex gap-3 text-sm leading-6 text-slate-600 dark:text-slate-300">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white text-xs font-black text-slate-700 ring-1 ring-slate-200 dark:bg-slate-950 dark:text-slate-200 dark:ring-slate-800">2</span>
                                        Select fixed offset or New York Close.
                                    </div>
                                    <div class="flex gap-3 text-sm leading-6 text-slate-600 dark:text-slate-300">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white text-xs font-black text-slate-700 ring-1 ring-slate-200 dark:bg-slate-950 dark:text-slate-200 dark:ring-slate-800">3</span>
                                        Save before importing MT5 history.
                                    </div>
                                </div>
                            </section>
                        </aside>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900/60 sm:px-7">
                    <p class="text-xs font-semibold leading-5 text-slate-500 dark:text-slate-400">
                        You can change this later from Portfolio Settings.
                    </p>

                    <div class="flex flex-col-reverse gap-3 sm:flex-row">
                        <button
                            type="button"
                            class="inline-flex items-center justify-center rounded-2xl border border-slate-300 bg-white px-5 py-3 text-xs font-black uppercase tracking-widest text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                            @click="emit('close')"
                        >
                            Later
                        </button>

                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-2 rounded-2xl bg-slate-950 px-5 py-3 text-xs font-black uppercase tracking-widest text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2 dark:bg-white dark:text-slate-950 dark:hover:bg-slate-200 dark:focus:ring-white dark:focus:ring-offset-slate-950"
                            @click="goToPortfolioSettings"
                        >
                            Review Settings
                            <ArrowRight class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
