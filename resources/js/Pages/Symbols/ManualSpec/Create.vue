<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/Common/InputError.vue';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
const props = defineProps({
    portfolios: { type: Array, default: () => [] },
    initial: { type: Object, default: () => ({}) },
    existingSpec: { type: Object, default: null },
});

const normalizeSymbol = (value) => String(value ?? '').toUpperCase().replace(/\s+/g, '').trim();
const normalizeCurrency = (value) => String(value ?? '').toUpperCase().replace(/\s+/g, '').slice(0, 10);

const canonicalizeSymbol = (value) => {
    const symbol = normalizeSymbol(value);

    if (!symbol) {
        return '';
    }

    return symbol.split('.')[0].split('-')[0].split('_')[0];
};

const defaultPortfolioId = props.initial?.portfolio_id ?? props.portfolios?.[0]?.id ?? '';

const form = useForm({
    portfolio_id: defaultPortfolioId,
    symbol_original: normalizeSymbol(props.initial?.symbol_original ?? ''),
    canonical_symbol: normalizeSymbol(props.initial?.canonical_symbol ?? canonicalizeSymbol(props.initial?.symbol_original ?? '')),
    contract_size: props.initial?.contract_size ?? '',
    tick_size: props.initial?.tick_size ?? '',
    tick_value: props.initial?.tick_value ?? '',
    volume_min: props.initial?.volume_min ?? '',
    volume_max: props.initial?.volume_max ?? '',
    volume_step: props.initial?.volume_step ?? '',
    point: props.initial?.point ?? '',
    digits: props.initial?.digits ?? '',
    profit_currency: normalizeCurrency(props.initial?.profit_currency ?? ''),
    margin_currency: normalizeCurrency(props.initial?.margin_currency ?? ''),
    base_currency: normalizeCurrency(props.initial?.base_currency ?? ''),
    quote_currency: normalizeCurrency(props.initial?.quote_currency ?? ''),
    trade_calc_mode: props.initial?.trade_calc_mode ?? '',
});

const selectedPortfolio = computed(() => props.portfolios.find(
    (portfolio) => Number(portfolio.id) === Number(form.portfolio_id)
) ?? null);

const isUpdating = computed(() => Boolean(props.existingSpec?.id));
const saveLabel = computed(() => isUpdating.value ? 'Update manual specs' : 'Save manual specs');
const statusText = computed(() => isUpdating.value ? 'Updating existing manual specs' : 'Creating portfolio manual specs');

const setSymbol = (event) => {
    const next = normalizeSymbol(event.target.value);
    form.symbol_original = next;

    if (!form.canonical_symbol) {
        form.canonical_symbol = canonicalizeSymbol(next);
    }
};

const setCanonical = (event) => {
    form.canonical_symbol = normalizeSymbol(event.target.value);
};

const setCurrency = (field, event) => {
    form[field] = normalizeCurrency(event.target.value);
};

const applyGoldPreset = () => {
    form.contract_size = form.contract_size || '100';
    form.tick_size = form.tick_size || '0.01';
    form.tick_value = form.tick_value || '1';
    form.volume_min = form.volume_min || '0.01';
    form.volume_step = form.volume_step || '0.01';
    form.point = form.point || '0.01';
    form.digits = form.digits || '2';
    form.profit_currency = form.profit_currency || 'USD';
    form.margin_currency = form.margin_currency || 'USD';
    form.quote_currency = form.quote_currency || 'USD';
    form.trade_calc_mode = form.trade_calc_mode || 'manual_cfd';
};

const submit = () => {
    form.post('/symbols/specs', {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Configure Symbol Specs" />

    <AuthenticatedLayout>
        <!-- Compact Header -->
        <div class="sticky -top-0 sm:-top-6 z-30 bg-white/70 dark:bg-slate-950/70 backdrop-blur-xl -mx-6 -mt-6 mb-8 px-4 sm:px-6 h-auto sm:h-[72px] py-4 sm:py-0 shadow-[0_1px_3px_rgba(0,0,0,0.05)] border-b border-gray-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-all duration-300">
            <div class="flex items-center gap-3">
                <Link 
                    href="/symbols" 
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-500 transition-colors dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-400"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-left"><path d="m15 18-6-6 6-6"/></svg>
                </Link>

                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white leading-none">Manual Symbol Specs</h2>
                    <p class="text-[10px] text-gray-400 dark:text-slate-500 font-bold mt-1.5 leading-none uppercase tracking-widest">Configure symbol calculation settings.</p>
                </div>
            </div>
            
            <div class="flex items-center gap-2">
                <Link
                    href="/trades/create"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    Back to manual trade
                </Link>
            </div>
        </div>

        <div class="mx-auto w-full max-w-screen-2xl">
            <div class="grid grid-cols-1 lg:grid-cols-[1.5fr_1fr] gap-6 items-start">
                <form class="bg-white dark:bg-slate-900 rounded-3xl border border-gray-200 dark:border-slate-800 p-6 shadow-sm space-y-8" @submit.prevent="submit">
                    <!-- Identity Section -->
                    <fieldset :disabled="form.processing" class="space-y-5">
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">Identity</h3>
                            <p class="mt-0.5 text-xs text-gray-400 dark:text-slate-500">Keep the broker symbol exact. Canonical symbol is used for grouping.</p>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <!-- Portfolio -->
                            <div>
                                <label for="portfolio_id" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Portfolio</label>
                                <select id="portfolio_id" v-model="form.portfolio_id" required class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-semibold text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20">
                                    <option value="" disabled>Choose portfolio</option>
                                    <option v-for="portfolio in portfolios" :key="portfolio.id" :value="portfolio.id">
                                        {{ portfolio.name }}{{ (portfolio.broker_name || portfolio.broker_server) ? ` - ${portfolio.broker_name || portfolio.broker_server}` : '' }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.portfolio_id" class="mt-2" />
                            </div>

                            <!-- Calculation mode -->
                            <div>
                                <label for="trade_calc_mode" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Calculation mode</label>
                                <input id="trade_calc_mode" v-model="form.trade_calc_mode" type="text" placeholder="manual_cfd" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-semibold text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" />
                                <InputError :message="form.errors.trade_calc_mode" class="mt-2" />
                            </div>

                            <!-- Broker symbol -->
                            <div>
                                <label for="symbol_original" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Broker symbol</label>
                                <input id="symbol_original" :value="form.symbol_original" required type="text" placeholder="XAUUSD.m" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-black uppercase tracking-widest text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" @input="setSymbol" />
                                <InputError :message="form.errors.symbol_original" class="mt-2" />
                            </div>

                            <!-- Canonical symbol -->
                            <div>
                                <label for="canonical_symbol" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Canonical symbol</label>
                                <input id="canonical_symbol" :value="form.canonical_symbol" type="text" placeholder="XAUUSD" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-black uppercase tracking-widest text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" @input="setCanonical" />
                                <InputError :message="form.errors.canonical_symbol" class="mt-2" />
                            </div>
                        </div>
                    </fieldset>

                    <!-- Contract & Tick Settings Section -->
                    <fieldset :disabled="form.processing" class="space-y-5 pt-6 border-t border-gray-100 dark:border-slate-800">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 dark:text-white">Contract and tick settings</h3>
                                <p class="mt-0.5 text-xs text-gray-400 dark:text-slate-500">These values drive manual PnL calculation.</p>
                            </div>
                            <PrimaryButton type="button" class="inline-flex items-center justify-center rounded-xl bg-amber-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-widest text-amber-600 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-400 dark:hover:bg-amber-500/20" @click="applyGoldPreset">
                                Gold CFD preset
                            </PrimaryButton>
                        </div>

                        <div class="grid gap-4 md:grid-cols-3">
                            <!-- Contract size -->
                            <div>
                                <label for="contract_size" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Contract size</label>
                                <input id="contract_size" v-model="form.contract_size" required type="text" inputmode="decimal" min="0" step="0.00000001" placeholder="100" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-semibold text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" />
                                <InputError :message="form.errors.contract_size" class="mt-2" />
                            </div>

                            <!-- Tick size -->
                            <div>
                                <label for="tick_size" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Tick size</label>
                                <input id="tick_size" v-model="form.tick_size" required type="text" inputmode="decimal" min="0" step="0.00000001" placeholder="0.01" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-semibold text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" />
                                <InputError :message="form.errors.tick_size" class="mt-2" />
                            </div>

                            <!-- Tick value -->
                            <div>
                                <label for="tick_value" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Tick value</label>
                                <input id="tick_value" v-model="form.tick_value" required type="text" inputmode="decimal" step="0.00000001" placeholder="1" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-semibold text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" />
                                <InputError :message="form.errors.tick_value" class="mt-2" />
                            </div>

                            <!-- Point -->
                            <div>
                                <label for="point" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Point</label>
                                <input id="point" v-model="form.point" type="text" inputmode="decimal" min="0" step="0.00000001" placeholder="0.01" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-semibold text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" />
                                <InputError :message="form.errors.point" class="mt-2" />
                            </div>

                            <!-- Digits -->
                            <div>
                                <label for="digits" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Digits</label>
                                <input id="digits" v-model="form.digits" type="text" inputmode="numeric" min="0" max="12" step="1" placeholder="2" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-semibold text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" />
                                <InputError :message="form.errors.digits" class="mt-2" />
                            </div>
                        </div>
                    </fieldset>

                    <!-- Volume and Currencies -->
                    <fieldset :disabled="form.processing" class="space-y-5 pt-6 border-t border-gray-100 dark:border-slate-800">
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">Volume and currencies</h3>
                        </div>

                        <div class="grid gap-4 md:grid-cols-3">
                            <div>
                                <label for="volume_min" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Volume min</label>
                                <input id="volume_min" v-model="form.volume_min" type="text" inputmode="decimal" min="0" step="0.00000001" placeholder="0.01" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-semibold text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" />
                                <InputError :message="form.errors.volume_min" class="mt-2" />
                            </div>

                            <div>
                                <label for="volume_max" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Volume max</label>
                                <input id="volume_max" v-model="form.volume_max" type="text" inputmode="decimal" min="0" step="0.00000001" placeholder="100" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-semibold text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" />
                                <InputError :message="form.errors.volume_max" class="mt-2" />
                            </div>

                            <div>
                                <label for="volume_step" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Volume step</label>
                                <input id="volume_step" v-model="form.volume_step" type="text" inputmode="decimal" min="0" step="0.00000001" placeholder="0.01" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-semibold text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" />
                                <InputError :message="form.errors.volume_step" class="mt-2" />
                            </div>
                        </div>
                        
                        <div class="grid gap-4 md:grid-cols-4">
                            <div>
                                <label for="profit_currency" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Profit Currency</label>
                                <input id="profit_currency" :value="form.profit_currency" type="text" placeholder="USD" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-black uppercase tracking-widest text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" @input="setCurrency('profit_currency', $event)" />
                                <InputError :message="form.errors.profit_currency" class="mt-2" />
                            </div>

                            <div>
                                <label for="margin_currency" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Margin Currency</label>
                                <input id="margin_currency" :value="form.margin_currency" type="text" placeholder="USD" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-black uppercase tracking-widest text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" @input="setCurrency('margin_currency', $event)" />
                                <InputError :message="form.errors.margin_currency" class="mt-2" />
                            </div>

                            <div>
                                <label for="quote_currency" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Quote Currency</label>
                                <input id="quote_currency" :value="form.quote_currency" type="text" placeholder="USD" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-black uppercase tracking-widest text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" @input="setCurrency('quote_currency', $event)" />
                                <InputError :message="form.errors.quote_currency" class="mt-2" />
                            </div>

                            <div>
                                <label for="base_currency" class="block text-xs font-bold text-gray-700 dark:text-slate-300">Base Currency</label>
                                <input id="base_currency" :value="form.base_currency" type="text" placeholder="XAU" class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-black uppercase tracking-widest text-gray-900 transition-all focus:ring-2 dark:bg-slate-950 dark:text-white ring-1 ring-transparent hover:ring-gray-200 dark:hover:ring-slate-700 focus:ring-indigo-500/20" @input="setCurrency('base_currency', $event)" />
                                <InputError :message="form.errors.base_currency" class="mt-2" />
                            </div>
                        </div>
                    </fieldset>

                    <!-- Actions Footer -->
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-4 pt-4 border-t border-gray-100 dark:border-slate-800">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            Saved specs will be attached to this portfolio and used by manual trade PnL calculation.
                        </p>

                        <PrimaryButton type="submit" :disabled="form.processing" class="h-11 px-6 bg-indigo-600 hover:bg-indigo-700 text-white rounded-2xl text-xs font-bold uppercase tracking-wider flex items-center justify-center transition-colors disabled:opacity-60">
                            {{ form.processing ? 'Saving...' : saveLabel }}
                        </PrimaryButton>
                    </div>
                </form>

                <!-- Right: Summary & Info Panel -->
                <aside class="space-y-6 lg:sticky lg:top-24">
                    <div class="bg-white dark:bg-slate-900 rounded-3xl border border-gray-200 dark:border-slate-800 p-6 shadow-sm">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white mb-5">Details</h3>
                        
                        <div class="space-y-6">
                            <div>
                                <p class="text-[9px] font-black uppercase tracking-[0.18em] text-slate-400">Status</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900 dark:text-white">{{ statusText }}</p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                    Manual specs are useful when the MT5 EA is unavailable or broker settings differ from catalog estimates.
                                </p>
                            </div>

                            <div class="pt-4 border-t border-gray-100 dark:border-slate-800">
                                <p class="text-[9px] font-black uppercase tracking-[0.18em] text-slate-400 mb-3">Portfolio Context</p>
                                <dl class="space-y-2 text-xs">
                                    <div class="flex justify-between gap-3">
                                        <dt class="text-slate-500 font-medium">Name</dt>
                                        <dd class="font-bold text-slate-900 dark:text-white">{{ selectedPortfolio?.name ?? 'Not selected' }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <dt class="text-slate-500 font-medium">Broker</dt>
                                        <dd class="font-bold text-slate-900 dark:text-white">{{ selectedPortfolio?.broker_name ?? selectedPortfolio?.broker_server ?? 'Manual' }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <dt class="text-slate-500 font-medium">Currency</dt>
                                        <dd class="font-bold text-slate-900 dark:text-white">{{ selectedPortfolio?.currency ?? '-' }}</dd>
                                    </div>
                                </dl>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs leading-5 text-amber-900 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-100">
                        <p class="font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 mb-1">Keep it exact</p>
                        <p>
                            Broker symbol should match exactly what you type in manual trades. For example, use <span class="font-mono bg-amber-200/50 dark:bg-amber-900/50 px-1 rounded">XAUUSD.m</span> if your broker uses that suffix.
                        </p>
                    </div>
                </aside>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

