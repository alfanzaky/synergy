<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, Deferred } from '@inertiajs/vue3';
import AddWatchlistModal from './AddWatchlistModal.vue';
import AddSymbolModal from './AddSymbolModal.vue';
import ChartPanel from './ChartPanel.vue';
import SymbolListPanel from './SymbolListPanel.vue';
import { useWatchlistLogic } from './useWatchlistLogic.js';
import { ref, watchEffect, onUnmounted } from 'vue';
import { Bookmark, Settings, Plus } from 'lucide-vue-next';

const props = defineProps({
    watchlists: {
        type: Object,
        default: () => ({ data: [] }),
    },
    portfolio: {
        type: Object,
        default: null,
    },
});

const {
    selectedItem,
    selectedSymbol,
    selectedWatchlistId,
    selectedSymbolType,
    selectedChartSymbol,
    currentChartInterval,
    chartIntervals,
    normalizedWatchlists,
    filteredItems,
    isPriceLoading,
    chartContainer,
    resolveSymbol,
    displaySymbol,
    canonicalSymbol,
    hasBrokerSpec,
    livePriceForItem,
    selectSymbol,
    changeChartInterval,
    getLivePrice,
    getSymbolCategory,
    formatPrice,
    formatChangePercent,
    showAddListModal,
    addListForm,
    showAddSymbolModal,
    addSymbolForm,
    submitAddList,
    openAddSymbol,
    submitAddSymbol,
    deleteItem,
    moveItem,
    togglePin,
    stopPriceFeed // Dapatkan fungsi cleanup
} = useWatchlistLogic(props);

const chartPanelRef = ref(null);

watchEffect(() => {
    if (chartPanelRef.value && chartPanelRef.value.tvChartContainer) {
        chartContainer.value = chartPanelRef.value.tvChartContainer;
    }
});

onUnmounted(() => {
    stopPriceFeed();
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Watchlist" />
        <!-- ─────────────────────────────────────────────────────────────── -->
        <!-- HEADER GLOBAL (Konsisten dengan Dashboard)                     -->
        <!-- ─────────────────────────────────────────────────────────────── -->
        <template #header>
 <div class="sticky top-0 z-20 bg-gray-50/95 dark:bg-slate-950/95 backdrop-blur-md mb-0 px-4 sm:px-6 h-auto py-2 sm:h-[60px] lg:h-[70px] shadow-sm border-b border-gray-200 dark:border-slate-800 flex items-center transition-all duration-300">
            <!-- Icon & Title -->
            <div class="flex items-center gap-3 mr-6 flex-shrink-0">
                <div class="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center shadow-lg shadow-indigo-200 dark:shadow-indigo-900/40">
                    <Bookmark class="w-4 h-4 text-white" :stroke-width="2" />
                </div>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white hidden sm:block">Watchlist</h2>
            </div>

            <!-- Tabs Navigation (Watchlist Switcher) -->
            <div role="tablist" class="flex items-center gap-2 sm:gap-4 h-full flex-1 overflow-x-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden">
                <Deferred data="watchlists">
                    <template #fallback>
                        <div class="flex items-center gap-4 h-full">
                            <div v-for="i in 3" :key="i" class="w-24 h-8 bg-gray-100 dark:bg-slate-800 animate-pulse rounded-lg"></div>
                        </div>
                    </template>
                    <div
                        v-for="wl in normalizedWatchlists"
                        :key="wl.id"
                        role="tab"
                        :aria-selected="selectedWatchlistId === wl.id"
                        class="group relative h-full flex-shrink-0"
                    >
                        <button
                            @click="selectedWatchlistId = wl.id"
                            :class="{
                                'border-b-2 border-indigo-600 dark:border-indigo-500 text-indigo-600 dark:text-indigo-400': selectedWatchlistId === wl.id,
                                'text-gray-600 dark:text-slate-400 hover:text-gray-900 dark:hover:text-white border-b-2 border-transparent': selectedWatchlistId !== wl.id,
                            }"
                            class="px-2 sm:px-4 py-3 font-medium flex items-center gap-2 transition-all text-sm h-full"
                        >
                            {{ wl.name }}
                            <span v-if="wl.items && wl.items.length > 0" class="text-2xs bg-gray-100 dark:bg-slate-800 px-1.5 py-0.5 rounded-full text-gray-500 dark:text-slate-400">
                                {{ wl.items.length }}
                            </span>
                        </button>
                    </div>
                </Deferred>
            </div>

            <!-- Actions & Controls -->
            <div class="flex-shrink-0 pl-3 sm:pl-4 border-l border-gray-200 dark:border-slate-800 ml-2 flex items-center gap-2">
                <!-- Settings / Manage Watchlists -->
                <Link
                    :href="route('watchlists.manage')"
                    class="p-2 text-gray-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 rounded-lg transition-colors"
                    title="Manage Watchlists"
                >
                    <Settings class="w-4 h-4" :stroke-width="2" />
                </Link>

                <!-- Create New Watchlist Button -->
                <button
                    @click="showAddListModal = true"
                    class="p-2 text-gray-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 rounded-lg transition-colors mr-1"
                    title="New Watchlist"
                >
                    <Plus class="w-4 h-4" :stroke-width="2" />
                </button>

                <!-- Add Symbol Button -->
                <button
                    @click="openAddSymbol()"
                    class="flex items-center gap-2 px-4 py-2 text-sm font-bold text-white bg-indigo-600 rounded-xl hover:bg-indigo-700 transition-all shadow-md shadow-indigo-100 dark:shadow-indigo-900/40 active:scale-95"
                >
                    <Plus class="w-4 h-4" :stroke-width="2.5" />
                    <span class="hidden md:inline">Add Symbol</span>
                    <span class="md:hidden">Add</span>
                </button>
            </div>
        </div>
        </template>

        <!-- ─────────────────────────────────────────────────────────────── -->
        <!-- MAIN CONTENT (Split Layout)                                    -->
        <!-- ─────────────────────────────────────────────────────────────── -->
        <div class="-mx-6 flex h-[calc(100vh-124px)] lg:h-[calc(100vh-134px)] overflow-hidden bg-gray-50 dark:bg-slate-950 border-t border-gray-200 dark:border-slate-800">

            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- PANEL KIRI — Symbol List                                    -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <SymbolListPanel
                :watchlists="watchlists"
                :filteredItems="filteredItems"
                :selectedSymbol="selectedSymbol"
                :normalizedWatchlists="normalizedWatchlists"
                :isPriceLoading="isPriceLoading"
                :resolveSymbol="resolveSymbol"
                :displaySymbol="displaySymbol"
                :canonicalSymbol="canonicalSymbol"
                :hasBrokerSpec="hasBrokerSpec"
                :livePriceForItem="livePriceForItem"
                :getSymbolCategory="getSymbolCategory"
                :formatPrice="formatPrice"
                :formatChangePercent="formatChangePercent"
                @select-symbol="selectSymbol"
                @open-add-symbol="openAddSymbol"
                @toggle-pin="togglePin"
                @move-item="moveItem"
                @delete-item="deleteItem"
            />

            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- PANEL KANAN — TV Advanced Chart                             -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <ChartPanel
                ref="chartPanelRef"
                :selectedSymbol="selectedChartSymbol || selectedSymbol"
                :priceSymbol="selectedItem ? displaySymbol(selectedItem) : selectedSymbol"
                :fallbackSymbol="selectedChartSymbol || selectedSymbol"
                :selectedSymbolType="selectedSymbolType"
                :currentInterval="currentChartInterval"
                :chartIntervals="chartIntervals"
                :changeChartInterval="changeChartInterval"
                :isPriceLoading="isPriceLoading"
                :getLivePrice="getLivePrice"
                :getSymbolCategory="getSymbolCategory"
                :formatPrice="formatPrice"
                :formatChangePercent="formatChangePercent"
            />
        </div>

        <!-- Modal Components -->
        <AddWatchlistModal
            :show="showAddListModal"
            :form="addListForm"
            @close="showAddListModal = false"
            @submit="submitAddList"
        />

        <AddSymbolModal
            :show="showAddSymbolModal"
            :form="addSymbolForm"
            :portfolio="portfolio"
            @close="showAddSymbolModal = false"
            @submit="submitAddSymbol"
        />
    </AuthenticatedLayout>
</template>
