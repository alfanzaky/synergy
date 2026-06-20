<script setup>
import Modal from '@/Components/Common/Modal.vue';
import { computed, watch } from 'vue';
import { useSymbolSearch } from '@/Composables/useSymbolSearch';
import { Search, X, Check, Loader2, Database } from 'lucide-vue-next';

const props = defineProps({
    show: Boolean,
    form: Object,
    portfolio: Object,
});

const emit = defineEmits(['close', 'submit']);

const {
    searchQuery,
    searchResults,
    isSearching,
    selectedSymbolItem,
    performSearch,
    resetSearch,
} = useSymbolSearch({
    portfolioId: computed(() => props.portfolio?.id),
});

const brokerSymbols = computed(() => {
    if (!props.show) return [];

    return searchResults.value;
});

const selectedSymbol = computed(() => {
    return selectedSymbolItem.value?.symbol || selectedSymbolItem.value?.display_symbol || null;
});

const symbolLabel = (item) => {
    return item.display_symbol || item.symbol || item.symbol_key || 'UNKNOWN';
};

const canonicalLabel = (item) => {
    return item.canonical_symbol || 'No canonical symbol';
};

const specValue = (value) => {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    return value;
};

const close = () => {
    resetSearch();
    emit('close');
};

const selectItem = (item) => {
    const brokerSymbol = symbolLabel(item);

    selectedSymbolItem.value = item;
    props.form.symbol = brokerSymbol;
    props.form.type = item.type || 'broker_symbol';
    props.form.name = item.name || brokerSymbol;
    props.form.api_ticker = item.api_ticker || brokerSymbol;
};

const submit = () => {
    if (selectedSymbolItem.value && props.form.symbol) {
        emit('submit');
    }
};

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            resetSearch();
            performSearch('');
        }
    }
);

watch(
    () => props.portfolio?.id,
    () => {
        if (props.show) {
            resetSearch();
            performSearch('');
        }
    }
);
</script>

<template>
    <Modal :show="show" max-width="lg" @close="close">
        <div class="overflow-hidden rounded-3xl bg-white shadow-xl dark:bg-slate-950">
            <!-- Header -->
            <div class="border-b border-slate-100 px-6 py-5 dark:border-slate-800">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <div class="flex h-9 w-9 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                <Database class="h-4 w-4" />
                            </div>


                        <div class="min-w-0">
                            <h3 class="text-base font-black tracking-tight text-slate-950 dark:text-white">
                                Add Broker Symbol
                            </h3>
                            <p class="mt-0.5 truncate text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ portfolio?.name || 'Active portfolio' }} · MT5 symbol inventory
                            </p>
                        </div>
                    </div>
                </div>

                <button
                    type="button"
                    @click="close"
                    class="flex h-9 w-9 items-center justify-center rounded-2xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none dark:hover:bg-slate-800 dark:hover:text-slate-200"
                    aria-label="Close modal"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>
        </div>

        <div class="p-6">
            <!-- Search -->
            <div class="relative">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4">
                    <Loader2
                        v-if="isSearching"
                        class="h-4 w-4 animate-spin text-indigo-500"
                    />
                    <Search
                        v-else
                        class="h-4 w-4 text-slate-400"
                    />
                </div>

                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Search exact broker symbol from MT5..."
                    class="h-12 w-full rounded-2xl border border-slate-200 bg-white pl-11 pr-4 text-sm font-bold text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100 dark:border-slate-800 dark:bg-slate-900 dark:text-white dark:focus:border-indigo-500 dark:focus:ring-indigo-500/10"
                    autofocus
                />
            </div>

            <!-- Results -->
            <div class="mt-5 min-h-[320px] max-h-[430px] overflow-y-auto pr-1 custom-scrollbar">
                <div v-if="brokerSymbols.length > 0" class="space-y-2">
                    <button
                        v-for="item in brokerSymbols"
                        :key="`${symbolLabel(item)}-${item.canonical_symbol || 'canonical'}`"
                        type="button"
                        @click="selectItem(item)"
                        class="group w-full rounded-2xl border px-4 py-3 text-left transition"
                        :class="selectedSymbol === item.symbol || selectedSymbol === item.display_symbol
                            ? 'border-indigo-300 bg-indigo-50/80 shadow-sm shadow-indigo-100 dark:border-indigo-500/40 dark:bg-indigo-500/10 dark:shadow-none'
                            : 'border-slate-100 bg-white hover:border-slate-200 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700 dark:hover:bg-slate-800/80'"
                    >
                        <div class="flex items-center justify-between gap-4">
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                                    <img
                                        v-if="item.source_logo"
                                        :src="item.source_logo"
                                        class="h-full w-full object-contain"
                                        alt=""
                                    />
                                    <span
                                        v-else
                                        class="text-[11px] font-black uppercase text-slate-500 dark:text-slate-300"
                                    >
                                        {{ symbolLabel(item).slice(0, 2) }}
                                    </span>
                                </div>

                                <div class="min-w-0">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <h4 class="truncate text-sm font-black uppercase tracking-tight text-slate-950 dark:text-white">
                                            {{ symbolLabel(item) }}
                                        </h4>

                                        <span
                                            v-if="item.broker_spec_status_label"
                                            class="hidden rounded-full px-2 py-0.5 text-[10px] font-black uppercase tracking-wide sm:inline-flex"
                                            :class="item.broker_spec_tone === 'success'
                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300'
                                                : item.broker_spec_tone === 'warning'
                                                    ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'
                                                    : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'"
                                        >
                                            {{ item.broker_spec_status_label }}
                                        </span>
                                    </div>

                                    <p class="mt-1 truncate text-xs font-semibold text-slate-500 dark:text-slate-400">
                                        {{ canonicalLabel(item) }}
                                        <span v-if="item.source">
                                            · {{ item.source }}
                                        </span>
                                    </p>

                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        <span
                                            v-if="specValue(item.broker_spec?.contract_size)"
                                            class="rounded-full bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                        >
                                            Contract {{ item.broker_spec.contract_size }}
                                        </span>

                                        <span
                                            v-if="specValue(item.broker_spec?.digits)"
                                            class="rounded-full bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                        >
                                            Digits {{ item.broker_spec.digits }}
                                        </span>

                                        <span
                                            v-if="specValue(item.broker_spec?.tick_size)"
                                            class="rounded-full bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                        >
                                            Tick {{ item.broker_spec.tick_size }}
                                        </span>

                                        <span
                                            v-if="specValue(item.broker_spec?.volume_min)"
                                            class="rounded-full bg-slate-100 px-2 py-1 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                        >
                                            Min lot {{ item.broker_spec.volume_min }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full border transition"
                                :class="selectedSymbol === item.symbol || selectedSymbol === item.display_symbol
                                    ? 'border-indigo-600 bg-indigo-600 text-white'
                                    : 'border-slate-300 text-transparent group-hover:border-indigo-400 dark:border-slate-600'"
                            >
                                <Check class="h-3.5 w-3.5 stroke-[3]" />
                            </div>
                        </div>
                    </button>
                </div>

                <div
                    v-else-if="isSearching"
                    class="flex h-[260px] flex-col items-center justify-center text-center"
                >
                    <Loader2 class="h-7 w-7 animate-spin text-indigo-500" />
                    <p class="mt-3 text-sm font-bold text-slate-700 dark:text-slate-200">
                        Loading broker symbols...
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        Reading symbol specs from database.
                    </p>
                </div>

                <div
                    v-else
                    class="flex h-[260px] flex-col items-center justify-center rounded-3xl border border-dashed border-slate-200 bg-slate-50/70 px-6 text-center dark:border-slate-800 dark:bg-slate-900/70"
                >
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm dark:bg-slate-800">
                        <Database class="h-5 w-5" />
                    </div>

                    <h4 class="mt-4 text-sm font-black text-slate-950 dark:text-white">
                        No broker symbols found
                    </h4>
                    <p class="mt-1 max-w-xs text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                        Run MT5 sync first so the EA can send broker symbol specs into the database.
                    </p>
                </div>
            </div>

            <!-- Error -->
            <transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0 -translate-y-1"
                enter-to-class="opacity-100 translate-y-0"
            >
                <div
                    v-if="form.errors?.symbol"
                    class="mt-4 rounded-2xl bg-rose-50 px-4 py-3 text-center dark:bg-rose-500/10"
                >
                    <span class="text-xs font-black text-rose-600 dark:text-rose-300">
                        {{ form.errors.symbol }}
                    </span>
                </div>
            </transition>

            <!-- Action -->
            <button
                type="button"
                @click="submit"
                :disabled="form.processing || !selectedSymbolItem"
                class="mt-5 h-12 w-full rounded-2xl text-xs font-black uppercase tracking-[0.16em] transition disabled:cursor-not-allowed"
                :class="selectedSymbolItem && !form.processing
                    ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200 hover:bg-indigo-700 dark:shadow-none'
                    : 'bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500'"
            >
                <span v-if="form.processing">Processing...</span>
                <span v-else>Add to watchlist</span>
            </button>
        </div>
    </div>
</Modal>
```

</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 5px;
}

.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 999px;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
</style>
