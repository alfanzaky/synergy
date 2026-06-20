<script setup>
import { ref, computed } from 'vue';
import { Search, Star, List, X } from 'lucide-vue-next';

const props = defineProps({
    modelValue:          { type: String,          default: '' },
    portfolioId:         { type: [Number, String], default: null },
    portfolios:          { type: Array,           default: () => [] },
    watchlistItems:      { type: Array,           default: () => [] },
    selectedPortfolioId: { type: [Number, String], default: null },
});

const emit = defineEmits(['update:modelValue', 'update:portfolioId']);

const searchQuery = ref(props.modelValue || '');

const toUpper = (v) => String(v ?? '').toUpperCase().trim();

const groupedWatchlist = computed(() => {
    const groups = {};
    for (const item of props.watchlistItems) {
        const key = item.watchlist || 'Watchlist';
        if (!groups[key]) groups[key] = [];
        groups[key].push(item);
    }
    return groups;
});

const filteredWatchlist = computed(() => {
    const q = searchQuery.value.toUpperCase();
    if (!q) return groupedWatchlist.value;
    const filtered = {};
    for (const [key, items] of Object.entries(groupedWatchlist.value)) {
        const matched = items.filter(i => toUpper(i.symbol).includes(q));
        if (matched.length) filtered[key] = matched;
    }
    return filtered;
});

const selectSymbol = (symbol) => {
    const upper = toUpper(symbol);
    searchQuery.value = upper;
    emit('update:modelValue', upper);
};

const onInput = (e) => {
    const val = e.target.value.toUpperCase().replace(/\s+/g, '');
    searchQuery.value = val;
    emit('update:modelValue', val);
};

const clearSymbol = () => {
    searchQuery.value = '';
    emit('update:modelValue', '');
};
</script>

<template>
    <div class="space-y-5">
        <!-- Portfolio -->
        <div class="flex flex-col gap-1.5">
            <label class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">Portfolio</label>
            <select
                :value="portfolioId"
                @change="emit('update:portfolioId', $event.target.value)"
                class="h-11 w-full rounded-2xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-950 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:focus:ring-indigo-500/20"
            >
                <option v-for="p in portfolios" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>
        </div>

        <!-- Symbol search -->
        <div class="flex flex-col gap-1.5">
            <label class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">Symbol</label>
            <div class="relative">
                <Search class="absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 dark:text-slate-500" />
                <input
                    type="text"
                    :value="searchQuery"
                    @input="onInput"
                    placeholder="XAUUSD, EURUSD, BTCUSD..."
                    class="h-14 w-full rounded-2xl border border-slate-200 bg-white pl-11 pr-11 text-base font-black uppercase tracking-widest text-slate-950 placeholder-slate-300 transition focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:placeholder-slate-700 dark:focus:ring-indigo-500/20"
                />
                <button v-if="searchQuery" @click="clearSymbol" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:text-slate-500 dark:hover:text-slate-300">
                    <X class="h-4 w-4" />
                </button>
            </div>

            <!-- Selected indicator -->
            <div v-if="modelValue" class="flex items-center gap-2 rounded-2xl border border-indigo-200 bg-indigo-50 px-4 py-2 dark:border-indigo-500/20 dark:bg-indigo-500/10">
                <span class="text-sm font-black tracking-widest text-indigo-700 dark:text-indigo-300">{{ modelValue }}</span>
                <span class="text-[10px] text-indigo-400 dark:text-indigo-500">selected</span>
            </div>
        </div>

        <!-- Watchlist -->
        <div v-if="watchlistItems.length > 0">
            <div class="mb-3 flex items-center gap-1.5">
                <List class="h-3.5 w-3.5 text-slate-400 dark:text-slate-500" />
                <span class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">Watchlist</span>
            </div>
            <div v-for="(items, groupName) in filteredWatchlist" :key="groupName" class="mb-4">
                <div class="mb-2 text-[9px] font-black uppercase tracking-widest text-slate-400 dark:text-slate-600">{{ groupName }}</div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="item in items"
                        :key="item.symbol"
                        @click="selectSymbol(item.symbol)"
                        class="rounded-xl border px-3 py-1.5 text-xs font-bold transition-all"
                        :class="toUpper(item.symbol) === modelValue
                            ? 'border-indigo-500 bg-indigo-600 text-white'
                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:border-indigo-500/40 dark:hover:bg-indigo-500/10 dark:hover:text-indigo-300'"
                    >
                        {{ item.symbol }}
                        <span v-if="item.name" class="ml-1 text-[9px] font-normal opacity-60">{{ item.name }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Empty watchlist -->
        <div v-if="watchlistItems.length === 0" class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-center dark:border-slate-700 dark:bg-slate-950/50">
            <Star class="mx-auto mb-2 h-5 w-5 text-slate-300 dark:text-slate-700" />
            <p class="text-xs text-slate-400 dark:text-slate-600">No watchlist items yet. Type a symbol above.</p>
        </div>
    </div>
</template>
