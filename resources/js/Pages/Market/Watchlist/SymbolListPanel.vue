<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { Deferred } from '@inertiajs/vue3';
import EmptyState from '@/Components/Common/EmptyState.vue';
import Dropdown from '@/Components/Common/Dropdown.vue';
import DropdownLink from '@/Components/Common/DropdownLink.vue';
import { Pin, CircleDollarSign, MoreVertical, ArrowRight, Trash2 } from 'lucide-vue-next';

const props = defineProps({
    watchlists: { type: [Array, Object], required: true },
    filteredItems: { type: Array, required: true },
    selectedSymbol: { type: [String, null], required: false },
    normalizedWatchlists: { type: Array, required: true },
    isPriceLoading: { type: Boolean, required: true },
    resolveSymbol: { type: Function, required: true },
    displaySymbol: { type: Function, required: true },
    canonicalSymbol: { type: Function, required: true },
    hasBrokerSpec: { type: Function, required: true },
    livePriceForItem: { type: Function, required: true },
    getSymbolCategory: { type: Function, required: true },
    formatPrice: { type: Function, required: true },
    formatChangePercent: { type: Function, required: true }
});

const emit = defineEmits([
    'select-symbol',
    'open-add-symbol',
    'toggle-pin',
    'move-item',
    'delete-item'
]);

// ── Virtual Scroll Logic ──────────────────────────────────────────────────────
const ITEM_HEIGHT = 73; // px
const BUFFER      = 5;  // extra items
const containerRef = ref(null);
const scrollTop    = ref(0);
const containerHeight = ref(800); // fallback

const onScroll = (e) => {
    scrollTop.value = e.target.scrollTop;
};

const visibleRange = computed(() => {
    const start = Math.max(0, Math.floor(scrollTop.value / ITEM_HEIGHT) - BUFFER);
    const end   = Math.min(
        props.filteredItems.length,
        Math.ceil((scrollTop.value + containerHeight.value) / ITEM_HEIGHT) + BUFFER
    );
    return { start, end };
});

const visibleItems = computed(() => {
    return props.filteredItems.slice(visibleRange.value.start, visibleRange.value.end)
        .map((item, index) => ({
            ...item,
            top: (visibleRange.value.start + index) * ITEM_HEIGHT
        }));
});

const totalHeight = computed(() => props.filteredItems.length * ITEM_HEIGHT);

const priceSourceBadgeText = (price = {}) => {
    if (price.source === 'mt5') return 'MT5';
    if (price.source === 'external') return 'EXT';
    if (price.source === 'stale' || price.isStale) return 'STALE';

    return 'FEED';
};

const priceSourceCaption = (price = {}) => {
    if (price.source === 'mt5') return 'Broker live';
    if (price.source === 'external') return 'Indicative external';
    if (price.source === 'stale' || price.isStale) return 'Last known quote';

    return price.sourceLabel || 'Market feed';
};

const priceSourceBadgeClass = (price = {}) => {
    if (price.source === 'mt5') {
        return 'bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 border-indigo-100 dark:border-indigo-800/50';
    }

    if (price.source === 'external') {
        return 'bg-amber-50 dark:bg-amber-900/20 text-amber-700 dark:text-amber-300 border-amber-100 dark:border-amber-800/50';
    }

    if (price.source === 'stale' || price.isStale) {
        return 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-300 border-slate-200 dark:border-slate-700';
    }

    return 'bg-gray-50 dark:bg-slate-900 text-gray-500 dark:text-slate-400 border-gray-100 dark:border-slate-800';
};

const priceSourceTitle = (price = {}) => {
    const label = price.sourceLabel || priceSourceCaption(price);
    const matchedSymbol = price.data?.matchedSymbol ? ` • ${price.data.matchedSymbol}` : '';
    const quotedAt = price.data?.quotedAt ? ` • ${price.data.quotedAt}` : '';

    return `${label}${matchedSymbol}${quotedAt}`;
};

// Riset scroll saat pindah watchlist
watch(() => props.filteredItems, () => {
    if (containerRef.value) {
        containerRef.value.scrollTop = 0;
        scrollTop.value = 0;
    }
}, { deep: false });

onMounted(() => {
    if (containerRef.value) {
        containerHeight.value = containerRef.value.clientHeight;
    }
});
</script>

<template>
    <div class="w-[320px] lg:w-[360px] flex-shrink-0 flex flex-col bg-white dark:bg-slate-950 border-r border-gray-200 dark:border-slate-800 overflow-hidden">
        
        <!-- Sub-Header: Live Indicator -->
        <div class="flex items-center justify-between px-4 py-3 bg-gray-50/50 dark:bg-slate-900/50 border-b border-gray-100 dark:border-slate-800">
            <span class="text-[11px] text-gray-400 dark:text-slate-500 font-bold uppercase tracking-widest">Symbol / Price</span>
            <div class="flex items-center gap-1.5 px-2 py-0.5 bg-emerald-50 dark:bg-emerald-900/20 rounded-full border border-emerald-100 dark:border-emerald-800/50">
                <span class="relative flex h-1.5 w-1.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-500"></span>
                </span>
                <span class="text-[9px] font-black text-emerald-600 dark:text-emerald-400 tracking-tighter">LIVE</span>
            </div>
        </div>

        <!-- Symbol List Area (Virtual Scroll Container) -->
        <div 
            ref="containerRef"
            class="flex-1 overflow-y-auto relative custom-scrollbar"
            @scroll="onScroll"
        >
            <Deferred data="watchlists">
                <template #fallback>
                    <div class="p-4 space-y-4">
                        <div v-for="i in 8" :key="i" class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gray-100 dark:bg-slate-900 rounded-xl animate-pulse"></div>
                                <div class="space-y-1.5">
                                    <div class="h-4 w-16 bg-gray-100 dark:bg-slate-800 rounded animate-pulse"></div>
                                    <div class="h-3 w-24 bg-gray-50 dark:bg-slate-900 rounded animate-pulse"></div>
                                </div>
                            </div>
                            <div class="space-y-1.5 text-right">
                                <div class="h-4 w-12 bg-gray-100 dark:bg-slate-800 rounded animate-pulse ml-auto"></div>
                                <div class="h-3 w-8 bg-gray-50 dark:bg-slate-900 rounded animate-pulse ml-auto"></div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Virtual Scroll Content -->
                <div v-if="filteredItems.length > 0" :style="{ height: totalHeight + 'px' }" class="relative">
                    <div
                        v-for="item in visibleItems"
                        :key="item.id"
                        @click="emit('select-symbol', item)"
                        :style="{ 
                            position: 'absolute', 
                            top: item.top + 'px', 
                            left: 0, 
                            right: 0, 
                            height: ITEM_HEIGHT + 'px' 
                        }"
                        :class="selectedSymbol === resolveSymbol(item)
                            ? 'bg-indigo-50/50 dark:bg-indigo-900/20 border-l-4 border-indigo-600'
                            : 'border-l-4 border-transparent hover:bg-gray-50/80 dark:hover:bg-slate-900/80'"
                        class="group grid grid-cols-[minmax(0,1fr)_92px_36px] items-center gap-2 px-3 py-3 cursor-pointer transition-all duration-200 border-b border-gray-50 dark:border-slate-800"
                    >
                        <!-- Kiri: kategori + simbol + label -->
                        <div class="flex items-center gap-3 min-w-0">
                            <!-- Pin Indicator -->
                            <div v-if="item.is_pinned" class="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-indigo-600 rounded-full shadow-sm shadow-indigo-200"></div>

                            <!-- Symbol Logo / Icon -->
                            <div class="relative flex-shrink-0">
                                <div
                                    v-if="item.source_logo"
                                    class="w-10 h-10 rounded-xl bg-white dark:bg-slate-900 shadow-sm border border-gray-100 dark:border-slate-800 flex items-center justify-center p-1.5"
                                >
                                    <img :src="item.source_logo" @error="item.source_logo = null" class="w-full h-full object-contain" :alt="item.source">
                                </div>
                                <div
                                    v-else
                                    :class="getSymbolCategory(canonicalSymbol(item), item.type).color"
                                    class="w-10 h-10 rounded-xl flex items-center justify-center shadow-sm flex-shrink-0"
                                >
                                    <CircleDollarSign class="w-5 h-5 opacity-80" :stroke-width="2" />
                                </div>
                                <!-- Asset Type Mini-Badge -->
                                <div class="absolute -bottom-1 -right-1 w-4 h-4 bg-white dark:bg-slate-950 rounded-full flex items-center justify-center shadow-sm border border-gray-50 dark:border-slate-800">
                                    <span class="w-2 h-2 rounded-full" :class="getSymbolCategory(canonicalSymbol(item), item.type).dot"></span>
                                </div>
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <p class="text-sm font-bold text-gray-900 dark:text-white truncate tracking-tight">{{ displaySymbol(item) }}</p>
                                    <Pin v-if="item.is_pinned" class="w-3 h-3 text-indigo-500 flex-shrink-0 fill-indigo-500" />
                                </div>
                                <div class="flex items-center gap-1.5 mt-0.5 min-w-0">
                                    <span class="text-[10px] text-gray-400 dark:text-slate-500 font-bold uppercase tracking-tighter truncate">
                                        {{ item.name || getSymbolCategory(canonicalSymbol(item), item.type).label }}
                                    </span>
                                    <span
                                        v-if="displaySymbol(item) !== canonicalSymbol(item)"
                                        class="text-[9px] font-black uppercase tracking-tighter text-indigo-500 dark:text-indigo-300 flex-shrink-0"
                                    >
                                        {{ canonicalSymbol(item) }}
                                    </span>
                                    <span
                                        v-if="hasBrokerSpec(item)"
                                        class="rounded border border-emerald-100 bg-emerald-50 px-1 text-[8px] font-black uppercase tracking-tighter text-emerald-600 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300 flex-shrink-0"
                                    >
                                        specs
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Kanan: harga + % perubahan -->
                        <div class="min-w-0 text-right">
                            <!-- Price state -->
                            <div class="transition-all duration-300">
                                <p class="text-sm font-bold text-gray-900 dark:text-white tabular-nums flex items-center justify-end gap-1 min-w-0">
                                    <span class="min-w-0 truncate">
                                        {{ livePriceForItem(item).price !== null
                                            ? formatPrice(livePriceForItem(item).price, displaySymbol(item), item.type)
                                            : '—' }}
                                    </span>
                                    
                                    <!-- Quote Source Badge -->
                                    <span
                                        v-if="livePriceForItem(item).price !== null"
                                        :class="priceSourceBadgeClass(livePriceForItem(item))"
                                        :title="priceSourceTitle(livePriceForItem(item))"
                                        class="text-[8px] px-1 rounded border font-black uppercase tracking-tighter flex-shrink-0"
                                    >
                                        {{ priceSourceBadgeText(livePriceForItem(item)) }}
                                    </span>
                                </p>
                                <p
                                    v-if="livePriceForItem(item).price !== null && livePriceForItem(item).change !== null"
                                    :class="livePriceForItem(item).change >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500 dark:text-rose-400'"
                                    class="text-[11px] font-bold tabular-nums mt-0.5 truncate"
                                >
                                    {{ formatChangePercent(livePriceForItem(item).change) }}
                                </p>
                                <p v-else-if="livePriceForItem(item).price === null" class="text-[10px] text-gray-400 dark:text-slate-500 font-medium mt-0.5">No quote</p>
                            </div>
                        </div>

                        <!-- Action Menu (reserved column, not hover-overlay) -->
                        <div class="flex h-9 w-9 items-center justify-center" @click.stop>
                            <Dropdown align="right" width="48">
                                <template #trigger>
                                    <button class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 dark:text-slate-500 hover:bg-gray-100 dark:hover:bg-slate-800 hover:text-gray-700 dark:hover:text-white transition-all duration-200" title="Actions">
                                        <MoreVertical class="w-5 h-5" />
                                    </button>
                                </template>
                                <template #content>
                                    <DropdownLink as="button" @click="emit('toggle-pin', item.watchlistId, item.id)" class="font-bold text-gray-700 flex items-center justify-between">
                                        {{ item.is_pinned ? 'Unpin from Top' : 'Pin to Top' }}
                                        <Pin class="w-3.5 h-3.5" :class="item.is_pinned ? 'text-indigo-600 fill-indigo-600' : 'text-gray-400'" :stroke-width="2" />
                                    </DropdownLink>

                                    <div class="border-t border-gray-100 dark:border-slate-800 my-1"></div>

                                    <div class="px-3 py-2 text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest border-b border-gray-50 dark:border-slate-800">Move To</div>
                                    <template v-for="targetWl in normalizedWatchlists" :key="targetWl.id">
                                        <DropdownLink v-if="targetWl.id !== item.watchlistId" as="button" @click="emit('move-item', item.watchlistId, item.id, targetWl.id)" class="font-bold text-gray-700 dark:text-slate-300 flex items-center justify-between">
                                            {{ targetWl.name }}
                                            <ArrowRight class="w-3 h-3 opacity-30" :stroke-width="2" />
                                        </DropdownLink>
                                    </template>

                                    <div class="border-t border-gray-100 dark:border-slate-800 my-1"></div>

                                    <DropdownLink as="button" @click="emit('delete-item', item.watchlistId, item.id)" class="font-bold text-rose-500 hover:text-rose-700 dark:hover:text-rose-400 flex items-center justify-between">
                                        Remove Symbol
                                        <Trash2 class="w-3 h-3" :stroke-width="2" />
                                    </DropdownLink>
                                </template>
                            </Dropdown>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="flex flex-col items-center justify-center h-full px-4 text-center py-20">
                    <EmptyState title="Watchlist Kosong" message="Simbol yang ditambahkan akan muncul di sini untuk pantauan harga." :showAction="true">
                        <template #action>
                            <button @click="emit('open-add-symbol')" class="h-12 px-6 bg-indigo-600 text-white text-[11px] font-black uppercase tracking-widest rounded-xl shadow-lg shadow-indigo-200 hover:bg-indigo-700 transition-all active:scale-95">
                                + Tambah Simbol
                            </button>
                        </template>
                    </EmptyState>
                </div>
            </Deferred>
        </div>
    </div>
</template>
