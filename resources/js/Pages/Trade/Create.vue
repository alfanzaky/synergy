<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { 
    ChevronLeft, 
    Clock3, 
    LoaderCircle, 
    ShieldCheck, 
    BriefcaseBusiness,
    TrendingUp,
    TrendingDown,
    DollarSign
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useManualTradeForm } from '@/Composables/useManualTradeForm';
import InputError from '@/Components/Common/InputError.vue';
import InputLabel from '@/Components/Common/InputLabel.vue';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import TextInput from '@/Components/Common/TextInput.vue';
import SymbolSelect from '@/Components/Domain/Trade/SymbolSelect.vue';

const props = defineProps({
    portfolios: {
        type: Array,
        default: () => [],
    },
    symbolSpecs: {
        type: Object,
        default: () => ({}),
    },
    symbolSpecsExact: {
        type: Object,
        default: () => ({
            portfolio: {},
            global: {},
        }),
    },
    symbolSpecsCanonical: {
        type: Object,
        default: () => ({
            portfolio: {},
            global: {},
        }),
    },
});

const page = usePage();

const defaultPortfolioId = computed(() => page.props.currentPortfolio?.id ?? props.portfolios[0]?.id ?? null);

const {
    form,
    hasPortfolios,
    selectedPortfolio,
    errorMessages,
    redirectHint,
    submit,
} = useManualTradeForm(
    {
        portfolios: props.portfolios,
        defaultPortfolioId: defaultPortfolioId.value,
    },
    {
        success: () => {},
        cancel: () => {},
    }
);

const canonicalizeSymbol = (symbol) => symbol
    .toUpperCase()
    .replace(/[._-](M|PRO|I|C|ECN|RAW|STP|STD)$/i, '')
    .replace(/(M|C)$/i, '');

const resolveSymbolSpec = (symbol, portfolioId) => {
    if (!symbol) {
        return null;
    }

    const symbolKey = symbol.toUpperCase();
    const canonicalSymbol = canonicalizeSymbol(symbolKey);
    const portfolioScope = String(portfolioId ?? '');

    return props.symbolSpecsExact?.portfolio?.[portfolioScope]?.[symbolKey]
        || props.symbolSpecsExact?.global?.[symbolKey]
        || props.symbolSpecsCanonical?.portfolio?.[portfolioScope]?.[canonicalSymbol]
        || props.symbolSpecsCanonical?.global?.[canonicalSymbol]
        || props.symbolSpecs?.[symbolKey]
        || null;
};

const currentSpec = computed(() => resolveSymbolSpec(form.symbol, form.portfolio_id));

const symbolOptions = computed(() => {
    const options = [];
    const seen = new Set();

    const pushOption = (value, spec, source, sourceLabel, portfolioScope = 0) => {
        if (!value || seen.has(`${source}:${portfolioScope}:${value}`)) {
            return;
        }

        seen.add(`${source}:${portfolioScope}:${value}`);

        options.push({
            value,
            label: value,
            canonical_symbol: spec?.canonical_symbol ?? value,
            source,
            source_label: sourceLabel,
            has_specs: true,
            spec_id: spec?.id ?? null,
            portfolio_id: spec?.portfolio_id ?? null,
            portfolio_scope: portfolioScope,
            tick_size: spec?.tick_size ?? null,
            tick_value: spec?.tick_value ?? null,
            confidence: spec?.confidence ?? 'synced',
        });
    };

    Object.entries(props.symbolSpecsExact?.global ?? {}).forEach(([value, spec]) => {
        pushOption(value, spec, 'global_spec', 'Global specs', 0);
    });

    Object.entries(props.symbolSpecsExact?.portfolio ?? {}).forEach(([portfolioScope, group]) => {
        Object.entries(group ?? {}).forEach(([value, spec]) => {
            pushOption(value, spec, 'broker_spec', 'Broker specs', portfolioScope);
        });
    });

    return options.sort((a, b) => {
        const priority = { broker_spec: 0, global_spec: 1 };

        return (priority[a.source] ?? 9) - (priority[b.source] ?? 9)
            || String(a.value).localeCompare(String(b.value));
    });
});

const submitDisabled = computed(() => form.processing
    || (form.status === 'closed' && form.symbol && !currentSpec.value && !form.use_fallback_estimate));

const estimatedPnl = computed(() => {
    if (form.status !== 'closed') {
        return null;
    }

    const entry = Number(form.entry_price);
    const exit = Number(form.exit_price);
    const volume = Number(form.volume);
    const commission = Number(form.commission) || 0;
    const swap = Number(form.swap) || 0;

    if (!entry || !exit || !volume) {
        return null;
    }

    if (currentSpec.value) {
        const { tick_size, tick_value } = currentSpec.value;
        const diff = form.type === 'buy' ? exit - entry : entry - exit;
        const ticks = diff / tick_size;
        const gross = ticks * tick_value * volume;
        return gross - commission + swap;
    }

    // Fallback naive calculation
    const naiveGross = form.type === 'buy'
        ? (exit - entry) * volume
        : (entry - exit) * volume;
    return naiveGross - commission + swap;
});
</script>

<template>
    <Head title="Add Manual Trade" />

    <AuthenticatedLayout>
        <!-- Compact Header -->
        <div class="sticky -top-0 sm:-top-6 z-30 bg-white/70 dark:bg-slate-950/70 backdrop-blur-xl -mx-6 -mt-6 mb-8 px-4 sm:px-6 h-auto sm:h-[72px] py-4 sm:py-0 shadow-[0_1px_3px_rgba(0,0,0,0.05)] border-b border-gray-100 dark:border-slate-800 flex items-center justify-between transition-all duration-300">
            <div class="flex items-center gap-3">
                <Link 
                    :href="form.status === 'closed' ? route('trades.history') : route('trades.index')" 
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-500 transition-colors dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-400"
                >
                    <ChevronLeft class="h-5 w-5" :stroke-width="2" />
                </Link>

                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white leading-none">Add Manual Trade</h2>
                    <p class="text-[10px] text-gray-400 dark:text-slate-500 font-bold mt-1.5 leading-none uppercase tracking-widest">Log an open or completed manual trade.</p>
                </div>
            </div>
        </div>

        <div v-if="!hasPortfolios" class="max-w-xl mx-auto rounded-[32px] border border-dashed border-gray-200 bg-gray-50/80 p-8 text-center dark:border-slate-800 dark:bg-slate-950/60 mt-12">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-500 dark:bg-indigo-500/15 dark:text-indigo-300">
                <BriefcaseBusiness class="h-7 w-7" />
            </div>
            <p class="mt-5 text-lg font-bold text-gray-900 dark:text-white">Create a portfolio before logging a manual trade.</p>
            <p class="mt-2 text-sm font-medium leading-relaxed text-gray-500 dark:text-slate-400">
                Every manual trade needs one destination portfolio so the entry lands in the right journal, analytics, and history views.
            </p>
            <div class="mt-6">
                <Link
                    :href="route('portfolios.index')"
                    class="inline-flex h-11 items-center justify-center rounded-2xl bg-indigo-600 px-6 text-sm font-bold text-white transition-colors hover:bg-indigo-700"
                >
                    Open Portfolios
                </Link>
            </div>
        </div>

        <!-- Main Form Grid Layout -->
        <div v-else class="grid grid-cols-1 lg:grid-cols-[1.5fr_1fr] gap-6 items-start">
            <!-- Left: Form Panel -->
            <form @submit.prevent="submit" class="bg-white dark:bg-slate-900 rounded-3xl border border-gray-200 dark:border-slate-800 p-6 shadow-sm space-y-6">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Trade Details</h3>
                    <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">Input details for manual trade execution.</p>
                </div>

                <!-- Error Messages Panel -->
                <div v-if="form.hasErrors" class="rounded-2xl border border-rose-200 bg-rose-50/80 p-4 dark:border-rose-500/20 dark:bg-rose-500/10">
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-xl bg-white text-rose-500 shadow-sm dark:bg-slate-950/70">
                            <ShieldCheck class="h-4 w-4 text-rose-500" />
                        </div>
                        <div>
                            <p class="text-xs font-bold text-rose-700 dark:text-rose-300">The trade still needs a few fixes before it can be saved.</p>
                            <ul class="mt-2 space-y-1 text-xs font-medium text-rose-600 dark:text-rose-200">
                                <li v-for="message in errorMessages" :key="message">{{ message }}</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <fieldset :disabled="form.processing" class="space-y-5">
                    <!-- Row 1: Portfolio & Trade Status -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <InputLabel for="trade-portfolio" value="Portfolio" />
                            <select
                                id="trade-portfolio"
                                v-model="form.portfolio_id"
                                class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-semibold text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20"
                                required
                            >
                                <option v-for="portfolio in portfolios" :key="portfolio.id" :value="portfolio.id">
                                    {{ portfolio.name }}
                                </option>
                            </select>
                            <InputError :message="form.errors.portfolio_id" />
                        </div>

                        <div>
                            <InputLabel value="Trade Status" />
                            <div class="mt-2 grid grid-cols-2 rounded-2xl bg-gray-50 p-1 dark:bg-slate-950">
                                <button
                                    type="button"
                                    @click="form.status = 'closed'"
                                    class="rounded-xl px-4 py-2 text-[11px] font-black uppercase tracking-widest transition-all"
                                    :class="form.status === 'closed'
                                        ? 'bg-slate-900 text-white shadow-sm dark:bg-slate-800 dark:text-white'
                                        : 'text-gray-400 hover:text-gray-600 dark:text-slate-500 dark:hover:text-slate-300'"
                                >
                                    Closed Trade
                                </button>
                                <button
                                    type="button"
                                    @click="form.status = 'open'"
                                    class="rounded-xl px-4 py-2 text-[11px] font-black uppercase tracking-widest transition-all"
                                    :class="form.status === 'open'
                                        ? 'bg-slate-900 text-white shadow-sm dark:bg-slate-800 dark:text-white'
                                        : 'text-gray-400 hover:text-gray-600 dark:text-slate-500 dark:hover:text-slate-300'"
                                >
                                    Open Trade
                                </button>
                            </div>
                            <InputError :message="form.errors.status" />
                        </div>
                    </div>

                    <!-- Row 2: Symbol, Side, Volume -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <SymbolSelect
                            v-model="form.symbol"
                            :options="symbolOptions"
                            :selected-portfolio-id="form.portfolio_id"
                            :error="form.errors.symbol"
                            autofocus
                        />

                        <div>
                            <InputLabel value="Side" />
                            <div class="mt-2 grid grid-cols-2 rounded-2xl bg-gray-50 p-1 dark:bg-slate-950">
                                <button
                                    type="button"
                                    @click="form.type = 'buy'"
                                    class="rounded-xl px-4 py-2 text-[11px] font-black uppercase tracking-widest transition-all"
                                    :class="form.type === 'buy'
                                        ? 'bg-emerald-100 text-emerald-700 shadow-sm dark:bg-emerald-500/20 dark:text-emerald-400'
                                        : 'text-gray-400 hover:text-gray-600 dark:text-slate-500 dark:hover:text-slate-300'"
                                >
                                    Buy
                                </button>
                                <button
                                    type="button"
                                    @click="form.type = 'sell'"
                                    class="rounded-xl px-4 py-2 text-[11px] font-black uppercase tracking-widest transition-all"
                                    :class="form.type === 'sell'
                                        ? 'bg-rose-100 text-rose-700 shadow-sm dark:bg-rose-500/20 dark:text-rose-400'
                                        : 'text-gray-400 hover:text-gray-600 dark:text-slate-500 dark:hover:text-slate-300'"
                                >
                                    Sell
                                </button>
                            </div>
                            <InputError :message="form.errors.type" />
                        </div>

                        <div>
                            <InputLabel for="trade-volume" value="Volume" />
                            <TextInput
                                id="trade-volume"
                                v-model="form.volume"
                                type="text"
                                inputmode="decimal"
                                class="mt-2 h-12 rounded-2xl px-4 text-sm"
                                placeholder="0.10"
                                required
                            />
                            <InputError :message="form.errors.volume" />
                        </div>
                    </div>

                    <!-- Row 3: Entry Price, Exit Price -->
                    <div class="grid grid-cols-1 gap-4" :class="form.status === 'closed' ? 'md:grid-cols-2' : 'md:grid-cols-1'">
                        <div>
                            <InputLabel for="trade-entry-price" value="Entry Price" />
                            <TextInput
                                id="trade-entry-price"
                                v-model="form.entry_price"
                                type="text"
                                inputmode="decimal"
                                class="mt-2 h-12 rounded-2xl px-4 text-sm"
                                placeholder="2650.50"
                                required
                            />
                            <InputError :message="form.errors.entry_price" />
                        </div>

                        <div v-if="form.status === 'closed'">
                            <InputLabel for="trade-exit-price" value="Exit Price" />
                            <TextInput
                                id="trade-exit-price"
                                v-model="form.exit_price"
                                type="text"
                                inputmode="decimal"
                                class="mt-2 h-12 rounded-2xl px-4 text-sm"
                                placeholder="2660.00"
                                required
                            />
                            <InputError :message="form.errors.exit_price" />
                        </div>
                    </div>

                    <!-- Row 3.5: Commission & Swap (Optional) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4" v-if="form.status === 'closed'">
                        <div>
                            <InputLabel for="trade-commission" value="Commission (Optional)" />
                            <TextInput
                                id="trade-commission"
                                v-model="form.commission"
                                type="text"
                                inputmode="decimal"
                                class="mt-2 h-12 rounded-2xl px-4 text-sm"
                                placeholder="0.00"
                            />
                            <InputError :message="form.errors.commission" />
                        </div>
                        <div>
                            <InputLabel for="trade-swap" value="Swap (Optional)" />
                            <TextInput
                                id="trade-swap"
                                v-model="form.swap"
                                type="text"
                                inputmode="decimal"
                                class="mt-2 h-12 rounded-2xl px-4 text-sm"
                                placeholder="0.00"
                            />
                            <InputError :message="form.errors.swap" />
                        </div>
                    </div>

                    <!-- Row 4: Opened At, Closed At -->
                    <div class="grid grid-cols-1 gap-4" :class="form.status === 'closed' ? 'md:grid-cols-2' : 'md:grid-cols-1'">
                        <div>
                            <InputLabel for="trade-opened-at" value="Opened At" />
                            <div class="relative">
                                <TextInput
                                    id="trade-opened-at"
                                    v-model="form.opened_at"
                                    type="datetime-local"
                                    class="mt-2 h-12 rounded-2xl pl-4 pr-10 text-sm w-full"
                                />
                                <Clock3 class="pointer-events-none absolute right-4 top-1/2 mt-1 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-slate-500" />
                            </div>
                            <InputError :message="form.errors.opened_at" />
                        </div>

                        <div v-if="form.status === 'closed'">
                            <InputLabel for="trade-closed-at" value="Closed At" />
                            <div class="relative">
                                <TextInput
                                    id="trade-closed-at"
                                    v-model="form.closed_at"
                                    type="datetime-local"
                                    class="mt-2 h-12 rounded-2xl pl-4 pr-10 text-sm w-full"
                                />
                                <Clock3 class="pointer-events-none absolute right-4 top-1/2 mt-1 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-slate-500" />
                            </div>
                            <InputError :message="form.errors.closed_at" />
                        </div>
                    </div>

                    <!-- Row 5: Notes -->
                    <div>
                        <InputLabel for="trade-notes" value="Notes (Optional)" />
                        <textarea
                            id="trade-notes"
                            v-model="form.notes"
                            rows="4"
                            class="mt-2 block w-full rounded-2xl border-none bg-gray-50 px-4 py-3 text-sm font-semibold text-gray-900 transition-all placeholder:text-gray-400 focus:ring-2 dark:bg-slate-950 dark:text-white dark:placeholder-slate-600 ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20"
                            placeholder="Setup context, execution notes, or a reminder for the journal."
                        ></textarea>
                        <InputError :message="form.errors.notes" />
                    </div>

                    <!-- Fallback Estimate Warning -->
                    <div v-if="!currentSpec && form.symbol && form.status === 'closed'" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/20 dark:bg-amber-500/10">
                        <div class="flex items-start gap-3">
                            <div class="mt-0.5 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-xl bg-white text-amber-500 shadow-sm dark:bg-slate-950/70">
                                <TrendingUp class="h-4 w-4 text-amber-500" />
                            </div>
                            <div>
                                <p class="text-xs font-bold text-amber-800 dark:text-amber-300">Symbol spec unavailable.</p>
                                <p class="mt-1 text-[11px] font-medium text-amber-700 dark:text-amber-400">
                                    We don't have the exact contract specification for {{ form.symbol }}. The system will calculate an estimated PnL using a naive 1:1 ratio. To ensure accuracy, sync your portfolio.
                                </p>
                                <label class="mt-3 flex items-center gap-2 cursor-pointer">
                                    <input 
                                        type="checkbox" 
                                        v-model="form.use_fallback_estimate" 
                                        class="rounded-md border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                    />
                                    <span class="text-xs font-semibold text-amber-900 dark:text-amber-200">I understand, use estimated PnL</span>
                                </label>
                                <InputError :message="form.errors.use_fallback_estimate" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <!-- Advanced Override (Closed Only) -->
                    <div v-if="form.status === 'closed'" class="pt-4 border-t border-gray-100 dark:border-slate-800">
                        <label class="flex items-center gap-2 cursor-pointer mb-4">
                            <input 
                                type="checkbox" 
                                v-model="form.pnl_overridden" 
                                class="rounded-md border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                            />
                            <span class="text-xs font-bold text-gray-700 dark:text-slate-300">Override Calculated PnL</span>
                        </label>

                        <div v-if="form.pnl_overridden" class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 dark:bg-slate-950 p-4 rounded-2xl">
                            <div>
                                <InputLabel for="trade-override-pnl" value="Final Net PnL" />
                                <TextInput
                                    id="trade-override-pnl"
                                    v-model="form.profit_loss_override"
                                    type="text"
                                    inputmode="decimal"
                                    class="mt-2 h-12 rounded-2xl px-4 text-sm"
                                    placeholder="-150.50"
                                />
                                <InputError :message="form.errors.profit_loss_override" />
                            </div>
                            <div>
                                <InputLabel for="trade-override-reason" value="Reason for Override" />
                                <TextInput
                                    id="trade-override-reason"
                                    v-model="form.pnl_override_reason"
                                    type="text"
                                    class="mt-2 h-12 rounded-2xl px-4 text-sm"
                                    placeholder="Slippage, split, partial close..."
                                />
                                <InputError :message="form.errors.pnl_override_reason" />
                            </div>
                        </div>
                    </div>
                </fieldset>

                <!-- Actions Footer -->
                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-4 pt-4 border-t border-gray-100 dark:border-slate-800">
                    <div class="flex items-center gap-2 text-xs text-gray-400 dark:text-slate-500">
                        <ShieldCheck class="w-4 h-4 text-emerald-500" />
                        <span>{{ redirectHint }}</span>
                    </div>

                    <div class="flex items-center gap-3 justify-end">
                        <Link
                            :href="form.status === 'closed' ? route('trades.history') : route('trades.index')"
                            class="inline-flex h-11 items-center justify-center rounded-2xl bg-gray-150 hover:bg-gray-200 text-gray-600 text-xs font-bold uppercase tracking-wider px-6 transition-colors dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300"
                        >
                            Cancel
                        </Link>

                        <PrimaryButton
                            type="submit"
                            class="h-11 px-6 bg-indigo-600 hover:bg-indigo-700 text-white rounded-2xl text-xs font-bold uppercase tracking-wider flex items-center gap-2"
                            :disabled="submitDisabled"
                        >
                            <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                            <span>{{ form.processing ? 'Saving...' : (form.status === 'closed' ? 'Save Closed Trade' : 'Save Open Trade') }}</span>
                        </PrimaryButton>
                    </div>
                </div>
            </form>

            <!-- Right: Live Summary Panel -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-gray-200 dark:border-slate-800 p-6 shadow-sm space-y-6 lg:sticky lg:top-24">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Summary</h3>
                    <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">Real-time trade contract preview.</p>
                </div>

                <div class="bg-gray-50 dark:bg-slate-950/60 rounded-2xl p-5 border border-gray-100/50 dark:border-slate-850/50 space-y-4">
                    <!-- Symbol, Status & Side -->
                    <div class="flex justify-between items-center pb-4 border-b border-gray-100 dark:border-slate-850">
                        <div>
                            <span class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500">Asset</span>
                            <div class="flex items-center gap-2 mt-0.5">
                                <div class="text-xl font-extrabold text-indigo-600 dark:text-indigo-400 uppercase tracking-wide">
                                    {{ form.symbol || '—' }}
                                </div>
                                <span v-if="form.symbol" 
                                    class="text-[9px] font-bold px-1.5 py-0.5 rounded-md uppercase tracking-wider"
                                    :class="currentSpec ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300' : 'bg-amber-50 text-amber-600 dark:bg-amber-500/20 dark:text-amber-300'"
                                >
                                    {{ currentSpec ? currentSpec.confidence : 'estimated' }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <div class="text-right mr-2">
                                <span class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500 block">Status</span>
                                <span class="text-xs font-bold text-gray-900 dark:text-white capitalize">
                                    {{ form.status }}
                                </span>
                            </div>

                            <div class="text-right">
                                <span class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500 block">Side</span>
                                <span 
                                    class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider border mt-1"
                                    :class="form.type === 'buy'
                                        ? 'bg-emerald-50 dark:bg-emerald-950/20 text-emerald-600 dark:text-emerald-400 border-emerald-100 dark:border-emerald-900/30'
                                        : 'bg-rose-50 dark:bg-rose-950/20 text-rose-600 dark:text-rose-400 border-rose-100 dark:border-rose-900/30'"
                                >
                                    <component :is="form.type === 'buy' ? TrendingUp : TrendingDown" class="w-3.5 h-3.5" />
                                    {{ form.type }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Volume, Entry & Exit Price -->
                    <div 
                        class="grid gap-4 pb-4 border-b border-gray-100 dark:border-slate-850"
                        :class="form.status === 'closed' ? 'grid-cols-3' : 'grid-cols-2'"
                    >
                        <div>
                            <span class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500">Volume</span>
                            <div class="text-sm font-extrabold text-gray-900 dark:text-white font-mono mt-0.5">
                                {{ form.volume || '0.00' }}
                            </div>
                        </div>

                        <div>
                            <span class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500">Entry Price</span>
                            <div class="text-sm font-extrabold text-gray-900 dark:text-white font-mono mt-0.5">
                                {{ form.entry_price || '0.00' }}
                            </div>
                        </div>

                        <div v-if="form.status === 'closed'">
                            <span class="text-[9px] uppercase tracking-widest font-bold text-gray-400 dark:text-slate-500">Exit Price</span>
                            <div class="text-sm font-extrabold text-gray-900 dark:text-white font-mono mt-0.5">
                                {{ form.exit_price || '0.00' }}
                            </div>
                        </div>
                    </div>

                    <!-- Estimated PnL (only if closed) -->
                    <div v-if="form.status === 'closed'" class="pb-4 border-b border-gray-100 dark:border-slate-850 pt-1 space-y-2">
                        <div class="flex justify-between items-center text-xs font-semibold text-gray-500 dark:text-slate-400">
                            <span class="text-[9px] uppercase tracking-widest font-bold text-slate-400 dark:text-slate-500">Net Profit/Loss</span>
                            <div class="flex flex-col items-end">
                                <span 
                                    class="text-sm font-black font-mono"
                                    :class="form.pnl_overridden 
                                        ? (Number(form.profit_loss_override) >= 0 ? 'text-emerald-500' : 'text-rose-500')
                                        : (estimatedPnl === null ? 'text-gray-900 dark:text-white' : (estimatedPnl >= 0 ? 'text-emerald-500' : 'text-rose-500'))"
                                >
                                    <template v-if="form.pnl_overridden && form.profit_loss_override">
                                        {{ Number(form.profit_loss_override) >= 0 ? '+' : '' }}{{ Number(form.profit_loss_override).toFixed(2) }}
                                    </template>
                                    <template v-else>
                                        {{ estimatedPnl === null ? '—' : (estimatedPnl >= 0 ? '+' : '') + estimatedPnl.toFixed(2) }}
                                    </template>
                                </span>
                                <span v-if="form.pnl_overridden" class="text-[9px] font-bold text-amber-500 uppercase tracking-widest">Overridden</span>
                            </div>
                        </div>
                    </div>

                    <!-- Portfolio -->
                    <div class="flex justify-between items-center text-xs font-semibold text-gray-500 dark:text-slate-400 pt-1">
                        <span class="text-[9px] uppercase tracking-widest font-bold text-slate-400 dark:text-slate-500">Destination</span>
                        <span class="text-gray-900 dark:text-white text-xs font-bold">{{ selectedPortfolio?.name || '—' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
