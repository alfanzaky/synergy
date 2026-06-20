<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import InputError from '@/Components/Common/InputError.vue';
import InputLabel from '@/Components/Common/InputLabel.vue';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import TextInput from '@/Components/Common/TextInput.vue';
import SymbolSelect from '@/Components/Domain/Trade/SymbolSelect.vue';
import { useManualTradeForm } from '@/Composables/useManualTradeForm';
import {
    AlertTriangle,
    BriefcaseBusiness,
    Clock3,
    LoaderCircle,
    NotebookPen,
    ShieldCheck,
    TrendingUp,
} from 'lucide-vue-next';

const props = defineProps({
    portfolios: {
        type: Array,
        default: () => [],
    },
    defaultPortfolioId: {
        type: [Number, String, null],
        default: null,
    },
    symbolOptions: {
        type: Array,
        default: () => [],
    },
    submitLabel: {
        type: String,
        default: 'Create Trade',
    },
    cancelLabel: {
        type: String,
        default: 'Cancel',
    },
    cancelHref: {
        type: String,
        default: null,
    },
    showCancelButton: {
        type: Boolean,
        default: true,
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['cancel', 'success']);
const isCompact = computed(() => props.compact === true);

const inputTone = (hasError) => hasError
    ? 'ring-2 ring-rose-500/20 focus:ring-rose-500/30'
    : 'ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700';

const panelTone = (hasError, compact = false) => [
    'block w-full border-none text-sm font-medium text-gray-900 transition-all placeholder:text-gray-400 focus:ring-2 dark:text-white dark:placeholder-slate-600',
    compact ? 'rounded-2xl px-4 py-3.5' : 'rounded-[28px] px-6 py-5',
    hasError
        ? 'bg-rose-50/70 ring-2 ring-rose-500/20 focus:ring-rose-500/30 dark:bg-rose-500/10'
        : 'bg-gray-50 dark:bg-slate-900 ring-1 ring-transparent hover:ring-gray-200 focus:ring-indigo-100 dark:hover:ring-slate-700 dark:focus:ring-indigo-500/20',
];

const textInputClass = (hasError, compact = false) => [
    compact ? 'mt-1 h-12 rounded-2xl px-4 text-sm' : 'mt-2 h-14 rounded-2xl px-6 text-sm',
    inputTone(hasError),
];

const helperTextClass = computed(() => isCompact.value
    ? 'mt-1 text-[11px] font-medium text-gray-500 dark:text-slate-400'
    : 'mt-2 text-xs font-medium text-gray-500 dark:text-slate-400'
);

const fieldSpacing = computed(() => isCompact.value ? 'mt-1 h-12' : 'mt-2 h-14');
const notesSpacing = computed(() => isCompact.value ? 'mt-1' : 'mt-2');

const {
    form,
    hasPortfolios,
    selectedPortfolio,
    errorMessages,
    redirectHint,
    submit,
    cancel,
} = useManualTradeForm(props, emit);
</script>

<template>
    <div v-if="!hasPortfolios" class="rounded-[32px] border border-dashed border-gray-200 bg-gray-50/80 p-8 text-center dark:border-slate-800 dark:bg-slate-950/60">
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

    <form v-else @submit.prevent="submit" :class="isCompact ? 'space-y-6' : 'space-y-8'">
        <div
            v-if="!isCompact"
            class="rounded-[32px] border border-gray-200/70 bg-white/85 p-6 shadow-sm backdrop-blur-xl dark:border-slate-800 dark:bg-slate-900/85"
        >
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-2xl">
                    <p class="text-[10px] font-black uppercase tracking-[0.3em] text-indigo-600 dark:text-indigo-400">Manual Entry</p>
                    <h3 class="mt-3 text-xl font-bold tracking-tight text-gray-900 dark:text-white">Capture a manual trade with broker-aware symbol selection.</h3>
                    <p class="mt-2 text-sm font-medium leading-relaxed text-gray-500 dark:text-slate-400">
                        Choose a synced broker symbol when available, fall back to catalog symbols when needed, or type a custom broker symbol without blocking the journal flow.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-2xl border border-gray-200/70 bg-gray-50/80 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/80">
                        <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500">Portfolio</p>
                        <p class="mt-2 text-sm font-bold text-gray-900 dark:text-white">{{ selectedPortfolio?.name ?? 'Select a destination' }}</p>
                    </div>

                    <div class="rounded-2xl border border-gray-200/70 bg-gray-50/80 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/80">
                        <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500">Symbol Sources</p>
                        <p class="mt-2 text-sm font-bold text-gray-900 dark:text-white">{{ symbolOptions.length }} available</p>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="form.hasErrors"
            :class="isCompact ? 'rounded-2xl border border-rose-200 bg-rose-50/80 p-4 dark:border-rose-500/20 dark:bg-rose-500/10' : 'rounded-[28px] border border-rose-200 bg-rose-50/80 p-5 dark:border-rose-500/20 dark:bg-rose-500/10'"
        >
            <div class="flex items-start gap-3">
                <div
                    :class="isCompact ? 'mt-0.5 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-xl bg-white text-rose-500 shadow-sm dark:bg-slate-950/70' : 'mt-0.5 flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-2xl bg-white text-rose-500 shadow-sm dark:bg-slate-950/70'"
                >
                    <AlertTriangle class="h-4 w-4" />
                </div>
                <div>
                    <p :class="isCompact ? 'text-xs font-bold text-rose-700 dark:text-rose-300' : 'text-sm font-bold text-rose-700 dark:text-rose-300'">
                        The trade still needs a few fixes before it can be saved.
                    </p>
                    <ul :class="isCompact ? 'mt-2 space-y-1 text-xs font-medium text-rose-600 dark:text-rose-200' : 'mt-3 space-y-1 text-sm font-medium text-rose-600 dark:text-rose-200'">
                        <li v-for="message in errorMessages" :key="message">{{ message }}</li>
                    </ul>
                </div>
            </div>
        </div>

        <fieldset :disabled="form.processing" :class="isCompact ? 'space-y-6' : 'space-y-8'">
            <div :class="isCompact ? 'grid grid-cols-1 gap-4 md:grid-cols-2' : 'grid grid-cols-1 gap-8 xl:grid-cols-[1.1fr_1.3fr]'">
                <div :class="isCompact ? 'space-y-4' : 'rounded-[32px] border border-gray-200/70 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900'">
                    <div v-if="!isCompact" class="flex items-start gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-500 dark:bg-indigo-500/15 dark:text-indigo-300">
                            <BriefcaseBusiness class="h-5 w-5" />
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Destination</h3>
                            <p class="mt-1 text-sm font-medium leading-relaxed text-gray-500 dark:text-slate-400">
                                Choose the portfolio and side first so the symbol selector can prioritize matching broker specs.
                            </p>
                        </div>
                    </div>

                    <div :class="isCompact ? 'grid grid-cols-1 gap-4 md:grid-cols-2' : 'mt-6 space-y-6'">
                        <div>
                            <InputLabel for="trade-portfolio" value="Portfolio" />
                            <select
                                id="trade-portfolio"
                                v-model="form.portfolio_id"
                                :class="[...panelTone(Boolean(form.errors.portfolio_id), isCompact), fieldSpacing]"
                                required
                            >
                                <option v-for="portfolio in portfolios" :key="portfolio.id" :value="portfolio.id">
                                    {{ portfolio.name }}
                                </option>
                            </select>
                            <p v-if="!isCompact" :class="helperTextClass">
                                {{ selectedPortfolio ? `This trade will be saved under ${selectedPortfolio.name}.` : 'Choose the portfolio that should own this trade.' }}
                            </p>
                            <InputError :message="form.errors.portfolio_id" />
                        </div>

                        <div>
                            <InputLabel value="Side" />
                            <div :class="isCompact ? 'mt-1 grid grid-cols-2 rounded-2xl bg-gray-50 p-1 dark:bg-slate-900' : 'mt-2 grid grid-cols-2 rounded-2xl bg-gray-50 p-1 dark:bg-slate-900'">
                                <button
                                    type="button"
                                    @click="form.type = 'buy'"
                                    class="rounded-xl px-4 py-3 text-[11px] font-black uppercase tracking-widest transition-all"
                                    :class="form.type === 'buy'
                                        ? 'bg-emerald-100 text-emerald-700 shadow-sm dark:bg-emerald-500/20 dark:text-emerald-400'
                                        : 'text-gray-400 hover:text-gray-600 dark:text-slate-500 dark:hover:text-slate-300'"
                                >
                                    Buy
                                </button>
                                <button
                                    type="button"
                                    @click="form.type = 'sell'"
                                    class="rounded-xl px-4 py-3 text-[11px] font-black uppercase tracking-widest transition-all"
                                    :class="form.type === 'sell'
                                        ? 'bg-rose-100 text-rose-700 shadow-sm dark:bg-rose-500/20 dark:text-rose-400'
                                        : 'text-gray-400 hover:text-gray-600 dark:text-slate-500 dark:hover:text-slate-300'"
                                >
                                    Sell
                                </button>
                            </div>
                            <InputError :message="form.errors.type" />
                        </div>
                    </div>
                </div>

                <div :class="isCompact ? 'space-y-4 md:col-span-2' : 'rounded-[32px] border border-gray-200/70 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900'">
                    <div v-if="!isCompact" class="flex items-start gap-4">
                        <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-500 dark:bg-indigo-500/15 dark:text-indigo-300">
                            <TrendingUp class="h-5 w-5" />
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Execution</h3>
                            <p class="mt-1 text-sm font-medium leading-relaxed text-gray-500 dark:text-slate-400">
                                Pick a known symbol when possible. Custom symbols still work when broker specs are missing.
                            </p>
                        </div>
                    </div>

                    <div :class="isCompact ? 'grid grid-cols-1 gap-4 md:grid-cols-2' : 'mt-6 grid grid-cols-1 gap-6 md:grid-cols-2'">
                        <SymbolSelect
                            v-model="form.symbol"
                            :options="symbolOptions"
                            :selected-portfolio-id="form.portfolio_id"
                            :error="form.errors.symbol"
                            autofocus
                        />

                        <div>
                            <InputLabel for="trade-volume" value="Volume" />
                            <TextInput
                                id="trade-volume"
                                v-model="form.volume"
                                type="text"
                                inputmode="decimal"
                                autocorrect="off"
                                autocomplete="off"
                                spellcheck="false"
                                :class="textInputClass(Boolean(form.errors.volume), isCompact)"
                                placeholder="0.10"
                                required
                            />
                            <InputError :message="form.errors.volume" />
                        </div>

                        <div>
                            <InputLabel for="trade-entry-price" value="Entry Price" />
                            <TextInput
                                id="trade-entry-price"
                                v-model="form.entry_price"
                                type="text"
                                inputmode="decimal"
                                autocorrect="off"
                                autocomplete="off"
                                spellcheck="false"
                                :class="textInputClass(Boolean(form.errors.entry_price), isCompact)"
                                placeholder="2650.50"
                                required
                            />
                            <InputError :message="form.errors.entry_price" />
                        </div>

                        <div>
                            <InputLabel for="trade-exit-price" :value="form.status === 'closed' ? 'Exit Price' : 'Exit Price (Optional)'" />
                            <TextInput
                                id="trade-exit-price"
                                v-model="form.exit_price"
                                type="text"
                                inputmode="decimal"
                                autocorrect="off"
                                autocomplete="off"
                                spellcheck="false"
                                :class="textInputClass(Boolean(form.errors.exit_price), isCompact)"
                                placeholder="2662.30"
                                :required="form.status === 'closed'"
                            />
                            <InputError :message="form.errors.exit_price" />
                        </div>

                        <div>
                            <InputLabel for="trade-opened-at" value="Opened At (Optional)" />
                            <div class="relative">
                                <TextInput
                                    id="trade-opened-at"
                                    v-model="form.opened_at"
                                    type="datetime-local"
                                    class="pr-12"
                                    :class="textInputClass(Boolean(form.errors.opened_at), isCompact)"
                                />
                                <Clock3 class="pointer-events-none absolute right-4 top-1/2 mt-1 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-slate-500" />
                            </div>
                            <InputError :message="form.errors.opened_at" />
                        </div>

                        <div v-if="form.status === 'closed'">
                            <InputLabel for="trade-closed-at" value="Closed At (Optional)" />
                            <div class="relative">
                                <TextInput
                                    id="trade-closed-at"
                                    v-model="form.closed_at"
                                    type="datetime-local"
                                    class="pr-12"
                                    :class="textInputClass(Boolean(form.errors.closed_at), isCompact)"
                                />
                                <Clock3 class="pointer-events-none absolute right-4 top-1/2 mt-1 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-slate-500" />
                            </div>
                            <InputError :message="form.errors.closed_at" />
                        </div>
                    </div>
                </div>
            </div>

            <div :class="isCompact ? 'rounded-2xl border border-gray-200/70 bg-white p-4 dark:border-slate-800 dark:bg-slate-900' : 'rounded-[32px] border border-gray-200/70 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900'">
                <div v-if="!isCompact" class="flex items-start gap-4">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-500 dark:bg-indigo-500/15 dark:text-indigo-300">
                        <NotebookPen class="h-5 w-5" />
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Notes</h3>
                        <p class="mt-1 text-sm font-medium leading-relaxed text-gray-500 dark:text-slate-400">
                            Add setup context, execution reasoning, or reminders for review.
                        </p>
                    </div>
                </div>

                <div :class="isCompact ? '' : 'mt-6'">
                    <InputLabel for="trade-notes" value="Notes (Optional)" />
                    <textarea
                        id="trade-notes"
                        v-model="form.notes"
                        :rows="isCompact ? 4 : 5"
                        :class="[...panelTone(Boolean(form.errors.notes), isCompact), notesSpacing]"
                        placeholder="Add setup context, risk plan, or execution notes."
                    ></textarea>
                    <InputError :message="form.errors.notes" />
                </div>
            </div>
        </fieldset>

        <div
            :class="isCompact
                ? 'flex flex-col gap-3 border-t border-gray-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between'
                : 'flex flex-col gap-4 border-t border-gray-100 pt-6 dark:border-slate-800 lg:flex-row lg:items-center lg:justify-between'"
        >
            <div class="inline-flex items-start gap-3 rounded-2xl bg-gray-50/90 px-4 py-3 text-left dark:bg-slate-900/80">
                <ShieldCheck class="mt-0.5 h-4 w-4 flex-shrink-0 text-emerald-500 dark:text-emerald-400" />
                <p :class="isCompact ? 'text-[11px] font-medium leading-relaxed text-gray-500 dark:text-slate-400' : 'text-xs font-medium leading-relaxed text-gray-500 dark:text-slate-400'">
                    {{ redirectHint }}
                </p>
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                <Link
                    v-if="showCancelButton && cancelHref"
                    :href="cancelHref"
                    class="inline-flex h-12 items-center justify-center rounded-2xl bg-gray-100 px-6 text-sm font-bold text-gray-600 transition-colors hover:bg-gray-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                >
                    {{ cancelLabel }}
                </Link>

                <button
                    v-else-if="showCancelButton"
                    type="button"
                    @click="cancel"
                    class="inline-flex h-12 items-center justify-center rounded-2xl bg-gray-100 px-6 text-sm font-bold text-gray-600 transition-colors hover:bg-gray-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                    :disabled="form.processing"
                >
                    {{ cancelLabel }}
                </button>

                <PrimaryButton
                    type="submit"
                    class="inline-flex h-12 items-center justify-center gap-2 rounded-2xl bg-indigo-600 px-6 text-sm font-bold text-white transition-colors hover:bg-indigo-700"
                    :disabled="form.processing"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    <span>{{ form.processing ? 'Saving Trade...' : submitLabel }}</span>
                </PrimaryButton>
            </div>
        </div>
    </form>
</template>
