<script setup>
import { Head, Link } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ShieldCheck,
    BriefcaseBusiness,
    TrendingUp,
    TrendingDown,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/Common/InputError.vue';
import FormInput from '@/Components/Common/FormInput.vue';
import Select from '@/Components/Common/Select.vue';
import Button from '@/Components/Common/Button.vue';
import SymbolSelect from '@/Components/Domain/Trade/SymbolSelect.vue';
import { useTradeCreatePage } from '@/Composables/useTradeCreatePage';

const props = defineProps({
    portfolios: { type: Array, default: () => [] },
    symbolSpecs: { type: Object, default: () => ({}) },
    symbolSpecsExact: { type: Object, default: () => ({ portfolio: {}, global: {} }) },
    symbolSpecsCanonical: { type: Object, default: () => ({ portfolio: {}, global: {} }) },
});

const {
    form,
    hasPortfolios,
    selectedPortfolio,
    errorMessages,
    redirectHint,
    submit,
    portfolioOptions,
    symbolOptions,
    currentSpec,
    submitDisabled,
    estimatedPnl,
} = useTradeCreatePage(props);
</script>

<template>
    <Head title="Add Manual Trade" />

    <AuthenticatedLayout>
        <!-- Page Header -->
        <div class="sticky top-0 z-30 bg-white/80 dark:bg-slate-950/80 backdrop-blur-xl -mx-6 -mt-6 mb-8 px-6 h-[68px] flex items-center gap-3 border-b border-gray-100/80 dark:border-slate-800/80">
            <Link
                :href="form.status === 'closed' ? route('trades.history') : route('trades.index')"
                class="flex h-9 w-9 items-center justify-center rounded-xl bg-gray-100 dark:bg-slate-800 text-gray-500 dark:text-slate-400 hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors"
            >
                <ChevronLeft class="h-4 w-4" :stroke-width="2.5" />
            </Link>
            <div>
                <h1 class="text-sm font-extrabold text-gray-900 dark:text-white leading-none">Add Manual Trade</h1>
                <p class="text-2xs text-gray-400 dark:text-slate-500 font-bold mt-1 leading-none uppercase tracking-widest">Log an open or completed trade</p>
            </div>
        </div>

        <!-- Empty State: No Portfolios -->
        <div v-if="!hasPortfolios" class="max-w-md mx-auto text-center py-16">
            <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-500 dark:text-indigo-400">
                <BriefcaseBusiness class="h-7 w-7" />
            </div>
            <p class="text-base font-extrabold text-gray-900 dark:text-white">No portfolio yet</p>
            <p class="mt-2 text-sm font-medium text-gray-500 dark:text-slate-400 leading-relaxed">
                Create a portfolio first so your trade lands in the right journal and analytics.
            </p>
            <Link
                :href="route('portfolios.index')"
                class="mt-6 inline-flex h-10 items-center gap-2 rounded-2xl bg-indigo-600 px-5 text-xs font-bold text-white hover:bg-indigo-700 transition-colors"
            >
                Open Portfolios
            </Link>
        </div>

        <!-- Main Form Grid -->
        <div v-else class="grid grid-cols-1 lg:grid-cols-[1.5fr_1fr] gap-6 items-start">

            <!-- Left: Form Card -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-7 space-y-6">

                <!-- Validation Errors -->
                <div v-if="form.hasErrors" class="flex items-start gap-3 rounded-2xl bg-rose-50 dark:bg-rose-500/10 px-4 py-3.5">
                    <ShieldCheck class="mt-0.5 h-4 w-4 shrink-0 text-rose-500" />
                    <div>
                        <p class="text-xs font-bold text-rose-700 dark:text-rose-300">Please fix the following before saving:</p>
                        <ul class="mt-1.5 space-y-0.5 text-xs font-medium text-rose-600 dark:text-rose-400">
                            <li v-for="msg in errorMessages" :key="msg">{{ msg }}</li>
                        </ul>
                    </div>
                </div>

                <form @submit.prevent="submit">
                    <fieldset :disabled="form.processing" class="space-y-5">

                        <!-- Row 1: Portfolio + Status -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <Select
                                id="trade-portfolio"
                                label="Portfolio"
                                v-model="form.portfolio_id"
                                :options="portfolioOptions"
                                :error="form.errors.portfolio_id"
                                required
                            />

                            <div>
                                <p class="mb-2 ml-1 text-2xs font-black uppercase tracking-widest text-gray-400 dark:text-slate-500">Trade Status</p>
                                <div class="h-14 grid grid-cols-2 rounded-2xl bg-gray-50 dark:bg-slate-800 p-1">
                                    <button
                                        type="button"
                                        @click="form.status = 'closed'"
                                        class="rounded-xl px-3 py-2 text-xs font-black uppercase tracking-widest transition-all duration-200"
                                        :class="form.status === 'closed'
                                            ? 'bg-white dark:bg-slate-700 text-gray-900 dark:text-white shadow-sm'
                                            : 'text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300'"
                                    >Closed</button>
                                    <button
                                        type="button"
                                        @click="form.status = 'open'"
                                        class="rounded-xl px-3 py-2 text-xs font-black uppercase tracking-widest transition-all duration-200"
                                        :class="form.status === 'open'
                                            ? 'bg-white dark:bg-slate-700 text-gray-900 dark:text-white shadow-sm'
                                            : 'text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300'"
                                    >Open</button>
                                </div>
                                <InputError :message="form.errors.status" />
                            </div>
                        </div>

                        <!-- Row 2: Symbol + Side + Volume -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <SymbolSelect
                                v-model="form.symbol"
                                :options="symbolOptions"
                                :selected-portfolio-id="form.portfolio_id"
                                :error="form.errors.symbol"
                                autofocus
                            />

                            <div>
                                <p class="mb-2 ml-1 text-2xs font-black uppercase tracking-widest text-gray-400 dark:text-slate-500">Side</p>
                                <div class="h-14 grid grid-cols-2 rounded-2xl bg-gray-50 dark:bg-slate-800 p-1">
                                    <button
                                        type="button"
                                        @click="form.type = 'buy'"
                                        class="rounded-xl px-3 py-2 text-xs font-black uppercase tracking-widest transition-all duration-200"
                                        :class="form.type === 'buy'
                                            ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-400'
                                            : 'text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300'"
                                    >Buy</button>
                                    <button
                                        type="button"
                                        @click="form.type = 'sell'"
                                        class="rounded-xl px-3 py-2 text-xs font-black uppercase tracking-widest transition-all duration-200"
                                        :class="form.type === 'sell'
                                            ? 'bg-rose-100 dark:bg-rose-500/20 text-rose-700 dark:text-rose-400'
                                            : 'text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300'"
                                    >Sell</button>
                                </div>
                                <InputError :message="form.errors.type" />
                            </div>

                            <FormInput
                                id="trade-volume"
                                label="Volume"
                                type="text"
                                inputmode="decimal"
                                v-model="form.volume"
                                :error="form.errors.volume"
                                placeholder="0.10"
                                required
                            />
                        </div>

                        <!-- Row 3: Entry / Exit Price -->
                        <div class="grid grid-cols-1 gap-4" :class="form.status === 'closed' ? 'sm:grid-cols-2' : ''">
                            <FormInput
                                id="trade-entry-price"
                                label="Entry Price"
                                type="text"
                                inputmode="decimal"
                                v-model="form.entry_price"
                                :error="form.errors.entry_price"
                                placeholder="2650.50"
                                required
                            />
                            <FormInput
                                v-if="form.status === 'closed'"
                                id="trade-exit-price"
                                label="Exit Price"
                                type="text"
                                inputmode="decimal"
                                v-model="form.exit_price"
                                :error="form.errors.exit_price"
                                placeholder="2660.00"
                                required
                            />
                        </div>

                        <!-- Row 4: Commission & Swap (closed only) -->
                        <div v-if="form.status === 'closed'" class="grid grid-cols-2 gap-4">
                            <FormInput
                                id="trade-commission"
                                label="Commission"
                                type="text"
                                inputmode="decimal"
                                v-model="form.commission"
                                :error="form.errors.commission"
                                placeholder="0.00"
                            />
                            <FormInput
                                id="trade-swap"
                                label="Swap"
                                type="text"
                                inputmode="decimal"
                                v-model="form.swap"
                                :error="form.errors.swap"
                                placeholder="0.00"
                            />
                        </div>

                        <!-- Row 5: Opened / Closed At -->
                        <div class="grid grid-cols-1 gap-4" :class="form.status === 'closed' ? 'sm:grid-cols-2' : ''">
                            <FormInput
                                id="trade-opened-at"
                                label="Opened At"
                                type="datetime-local"
                                v-model="form.opened_at"
                                :error="form.errors.opened_at"
                            />
                            <FormInput
                                v-if="form.status === 'closed'"
                                id="trade-closed-at"
                                label="Closed At"
                                type="datetime-local"
                                v-model="form.closed_at"
                                :error="form.errors.closed_at"
                            />
                        </div>

                        <!-- Row 6: Notes -->
                        <FormInput
                            id="trade-notes"
                            label="Notes (Optional)"
                            type="textarea"
                            v-model="form.notes"
                            :error="form.errors.notes"
                            placeholder="Setup context, execution notes, or a reminder for the journal."
                            rows="3"
                        />

                        <!-- Fallback Estimate Warning -->
                        <div v-if="!currentSpec && form.symbol && form.status === 'closed'" class="flex items-start gap-3 rounded-2xl bg-amber-50 dark:bg-amber-500/10 px-4 py-3.5">
                            <TrendingUp class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
                            <div>
                                <p class="text-xs font-bold text-amber-800 dark:text-amber-300">Symbol spec unavailable</p>
                                <p class="mt-1 text-xs font-medium text-amber-700 dark:text-amber-400 leading-relaxed">
                                    No contract spec for <strong>{{ form.symbol }}</strong>. PnL will be estimated using a naive 1:1 ratio. Sync your portfolio for accuracy.
                                </p>
                                <label class="mt-3 flex items-center gap-2 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        v-model="form.use_fallback_estimate"
                                        class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                    />
                                    <span class="text-xs font-semibold text-amber-900 dark:text-amber-200">I understand, use estimated PnL</span>
                                </label>
                                <InputError :message="form.errors.use_fallback_estimate" class="mt-1" />
                            </div>
                        </div>

                        <!-- PnL Override (closed only) -->
                        <div v-if="form.status === 'closed'" class="rounded-2xl bg-gray-50 dark:bg-slate-800/60 px-4 py-4 space-y-4">
                            <label class="flex items-center gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    v-model="form.pnl_overridden"
                                    class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                />
                                <span class="text-xs font-bold text-gray-700 dark:text-slate-300">Override Calculated PnL</span>
                            </label>

                            <div v-if="form.pnl_overridden" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <FormInput
                                    id="trade-override-pnl"
                                    label="Final Net PnL"
                                    type="text"
                                    inputmode="decimal"
                                    v-model="form.profit_loss_override"
                                    :error="form.errors.profit_loss_override"
                                    placeholder="-150.50"
                                />
                                <FormInput
                                    id="trade-override-reason"
                                    label="Reason"
                                    type="text"
                                    v-model="form.pnl_override_reason"
                                    :error="form.errors.pnl_override_reason"
                                    placeholder="Slippage, partial close..."
                                />
                            </div>
                        </div>

                    </fieldset>

                    <!-- Actions -->
                    <div class="flex items-center justify-between gap-4 mt-6">
                        <span class="flex items-center gap-1.5 text-xs text-gray-400 dark:text-slate-500">
                            <ShieldCheck class="h-3.5 w-3.5 text-emerald-500" />
                            {{ redirectHint }}
                        </span>
                        <div class="flex items-center gap-3">
                            <Link
                                :href="form.status === 'closed' ? route('trades.history') : route('trades.index')"
                                class="inline-flex h-10 items-center rounded-2xl bg-gray-100 dark:bg-slate-800 px-5 text-xs font-bold text-gray-600 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors"
                            >
                                Cancel
                            </Link>
                            <Button
                                type="submit"
                                size="lg"
                                :disabled="submitDisabled"
                                :loading="form.processing"
                            >
                                {{ form.processing ? 'Saving...' : (form.status === 'closed' ? 'Save Closed Trade' : 'Save Open Trade') }}
                            </Button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Right: Live Summary -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 space-y-5 lg:sticky lg:top-24">
                <div>
                    <h3 class="text-sm font-extrabold text-gray-900 dark:text-white">Summary</h3>
                    <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">Live trade preview</p>
                </div>

                <!-- Asset + Side -->
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-2xs uppercase tracking-widest font-black text-gray-400 dark:text-slate-500">Asset</span>
                        <div class="flex items-center gap-1.5 mt-1">
                            <span class="text-2xl font-extrabold text-indigo-600 dark:text-indigo-400 uppercase tracking-wide leading-none">
                                {{ form.symbol || '—' }}
                            </span>
                            <span
                                v-if="form.symbol"
                                class="self-center text-2xs font-bold px-1.5 py-0.5 rounded-lg uppercase tracking-wider"
                                :class="currentSpec
                                    ? 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300'
                                    : 'bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300'"
                            >
                                {{ currentSpec ? currentSpec.confidence : 'est.' }}
                            </span>
                        </div>
                    </div>
                    <span
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-2xs font-black uppercase tracking-wider mt-1"
                        :class="form.type === 'buy'
                            ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-400'
                            : 'bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-400'"
                    >
                        <component :is="form.type === 'buy' ? TrendingUp : TrendingDown" class="h-3 w-3" />
                        {{ form.type }}
                    </span>
                </div>

                <!-- Stat Grid -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-2xl bg-gray-50 dark:bg-slate-800/60 px-4 py-3">
                        <span class="text-2xs uppercase tracking-widest font-black text-gray-400 dark:text-slate-500">Volume</span>
                        <div class="text-sm font-extrabold text-gray-900 dark:text-white font-mono mt-1">{{ form.volume || '—' }}</div>
                    </div>
                    <div class="rounded-2xl bg-gray-50 dark:bg-slate-800/60 px-4 py-3">
                        <span class="text-2xs uppercase tracking-widest font-black text-gray-400 dark:text-slate-500">Entry</span>
                        <div class="text-sm font-extrabold text-gray-900 dark:text-white font-mono mt-1">{{ form.entry_price || '—' }}</div>
                    </div>
                    <div v-if="form.status === 'closed'" class="rounded-2xl bg-gray-50 dark:bg-slate-800/60 px-4 py-3">
                        <span class="text-2xs uppercase tracking-widest font-black text-gray-400 dark:text-slate-500">Exit</span>
                        <div class="text-sm font-extrabold text-gray-900 dark:text-white font-mono mt-1">{{ form.exit_price || '—' }}</div>
                    </div>
                    <div class="rounded-2xl bg-gray-50 dark:bg-slate-800/60 px-4 py-3">
                        <span class="text-2xs uppercase tracking-widest font-black text-gray-400 dark:text-slate-500">Status</span>
                        <div class="text-sm font-extrabold text-gray-900 dark:text-white capitalize mt-1">{{ form.status }}</div>
                    </div>
                </div>

                <!-- Net PnL (closed only) -->
                <div v-if="form.status === 'closed'" class="rounded-2xl bg-gray-50 dark:bg-slate-800/60 px-4 py-4">
                    <span class="text-2xs uppercase tracking-widest font-black text-gray-400 dark:text-slate-500">Net P&L</span>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span
                            class="text-xl font-black font-mono"
                            :class="form.pnl_overridden
                                ? (Number(form.profit_loss_override) >= 0 ? 'text-emerald-500' : 'text-rose-500')
                                : (estimatedPnl === null ? 'text-gray-900 dark:text-white' : estimatedPnl >= 0 ? 'text-emerald-500' : 'text-rose-500')"
                        >
                            <template v-if="form.pnl_overridden && form.profit_loss_override">
                                {{ Number(form.profit_loss_override) >= 0 ? '+' : '' }}{{ Number(form.profit_loss_override).toFixed(2) }}
                            </template>
                            <template v-else>
                                {{ estimatedPnl === null ? '—' : (estimatedPnl >= 0 ? '+' : '') + estimatedPnl.toFixed(2) }}
                            </template>
                        </span>
                        <span v-if="form.pnl_overridden" class="text-2xs font-bold text-amber-500 uppercase tracking-widest">overridden</span>
                    </div>
                </div>

                <!-- Portfolio destination -->
                <div class="flex items-center justify-between">
                    <span class="text-2xs uppercase tracking-widest font-black text-gray-400 dark:text-slate-500">Portfolio</span>
                    <span class="text-xs font-bold text-gray-900 dark:text-white">{{ selectedPortfolio?.name || '—' }}</span>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
