<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/Common/InputError.vue';
import InputLabel from '@/Components/Common/InputLabel.vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    options: { type: Array, default: () => [] },
    selectedPortfolioId: { type: [Number, String, null], default: null },
    error: { type: String, default: '' },
    autofocus: { type: Boolean, default: false },
    showConfigureLink: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue']);
const page = usePage();
const listId = `symbol-options-${Math.random().toString(36).slice(2)}`;

const toUpperSymbol = (value) => String(value ?? '').toUpperCase().trim();

const normalizedValue = computed(() => toUpperSymbol(props.modelValue));
const portfolioId = computed(() => String(props.selectedPortfolioId ?? ''));

const catalogOptions = computed(() => {
    const existingSymbols = new Set(props.options.map((option) => toUpperSymbol(option.value)));

    return (page.props.symbolCatalog ?? [])
        .map((catalogSymbol) => {
            const symbol = toUpperSymbol(catalogSymbol?.symbol);

            if (!symbol || existingSymbols.has(symbol)) {
                return null;
            }

            return {
                value: symbol,
                label: catalogSymbol?.name ? `${symbol} - ${catalogSymbol.name}` : symbol,
                canonical_symbol: symbol,
                source: 'master_symbol',
                source_label: 'Catalog',
                has_specs: false,
                spec_id: null,
                portfolio_id: null,
                portfolio_scope: null,
                tick_size: null,
                tick_value: null,
                confidence: 'catalog',
            };
        })
        .filter(Boolean);
});

const allOptions = computed(() => [...props.options, ...catalogOptions.value]);

const visibleOptions = computed(() => allOptions.value.filter((option) => {
    if (option.source === 'master_symbol') {
        return true;
    }

    if (String(option.portfolio_scope ?? '') === '0') {
        return true;
    }

    if (!portfolioId.value) {
        return true;
    }

    return String(option.portfolio_scope ?? option.portfolio_id ?? '') === portfolioId.value;
}));

const selectedOption = computed(() => visibleOptions.value.find(
    (option) => toUpperSymbol(option.value) === normalizedValue.value
) ?? null);

const hasSpecs = computed(() => Boolean(selectedOption.value?.has_specs));

const needsSpecs = computed(() => Boolean(
    props.showConfigureLink
    && normalizedValue.value
    && !hasSpecs.value
));

const badgeLabel = computed(() => {
    if (!normalizedValue.value) {
        return 'Select';
    }

    if (!selectedOption.value) {
        return 'Custom';
    }

    return selectedOption.value.source_label || (selectedOption.value.has_specs ? 'Specs' : 'Catalog');
});

const badgeClass = computed(() => {
    if (!normalizedValue.value) {
        return 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400';
    }

    if (!selectedOption.value) {
        return 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300';
    }

    return selectedOption.value.has_specs
        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
        : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300';
});

const helperText = computed(() => {
    if (!normalizedValue.value) {
        return visibleOptions.value.length > 0
            ? 'Choose a saved symbol or type a broker symbol.'
            : 'Type a broker symbol manually.';
    }

    if (!selectedOption.value) {
        return 'Custom symbol. Exact broker specs are not available yet.';
    }

    return selectedOption.value.has_specs
        ? 'Using synced or saved symbol specs for this portfolio.'
        : 'Catalog symbol only. Configure specs for accurate manual PnL.';
});

const configureSpecsHref = computed(() => {
    if (!needsSpecs.value) {
        return null;
    }

    const params = new URLSearchParams({
        symbol: normalizedValue.value,
    });

    if (portfolioId.value) {
        params.set('portfolio_id', portfolioId.value);
    }

    return `/symbols/specs/create?${params.toString()}`;
});

const updateValue = (event) => {
    emit('update:modelValue', event.target.value.toUpperCase().replace(/\s+/g, ''));
};
</script>

<template>
    <div>
        <div class="flex items-center justify-between gap-3">
            <InputLabel for="trade-symbol" value="Symbol" />
            <span class="rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-widest" :class="badgeClass">
                {{ badgeLabel }}
            </span>
        </div>

        <input
            id="trade-symbol"
            :value="modelValue"
            :list="listId"
            type="text"
            class="mt-2 block h-12 w-full rounded-2xl border-none bg-gray-50 px-4 text-sm font-semibold uppercase tracking-[0.14em] text-gray-900 ring-1 ring-transparent transition-all placeholder:text-gray-400 hover:ring-gray-200 focus:ring-2 focus:ring-indigo-500/20 dark:bg-slate-950 dark:text-white dark:placeholder-slate-600 dark:hover:ring-slate-700"
            :class="error ? 'ring-2 ring-rose-500/20 focus:ring-rose-500/30' : ''"
            placeholder="XAUUSD"
            required
            :autofocus="autofocus"
            autocomplete="off"
            @input="updateValue"
        />

        <datalist :id="listId">
            <option
                v-for="option in visibleOptions"
                :key="`${option.source}:${option.portfolio_scope ?? option.portfolio_id ?? 'catalog'}:${option.value}`"
                :value="option.value"
            >
                {{ option.label }} · {{ option.source_label }}
            </option>
        </datalist>

        <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-[11px] font-medium leading-relaxed text-gray-500 dark:text-slate-400">
                {{ helperText }}
            </p>

            <Link
                v-if="configureSpecsHref"
                :href="configureSpecsHref"
                class="inline-flex items-center justify-center rounded-full border border-amber-200 bg-amber-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-widest text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200"
            >
                Configure specs
            </Link>
        </div>

        <InputError :message="error" />
    </div>
</template>
