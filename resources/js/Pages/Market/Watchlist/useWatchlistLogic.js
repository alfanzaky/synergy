import { ref, computed, watch, nextTick } from 'vue';
import { useTradingView } from '@/Composables/useTradingView';
import { useWatchlistActions } from '@/Composables/useWatchlistActions';
import { useMarketStore } from '@/Composables/useMarketStore';
import { useBrokerLivePrices } from '@/Composables/useBrokerLivePrices';

const SELECTION_STORAGE_KEY = 'ultrade:watchlist:last-selection:v1';

const canUseStorage = () => typeof window !== 'undefined' && Boolean(window.localStorage);

const readStoredSelection = () => {
    if (!canUseStorage()) {
        return {
            lastWatchlistId: null,
            byWatchlist: {},
        };
    }

    try {
        const raw = window.localStorage.getItem(SELECTION_STORAGE_KEY);
        const parsed = raw ? JSON.parse(raw) : null;

        if (!parsed) {
            return {
                lastWatchlistId: null,
                byWatchlist: {},
            };
        }

        // Backward-compatible shape if this key was ever stored as one flat object.
        if (!parsed.byWatchlist && parsed.watchlistId) {
            return {
                lastWatchlistId: parsed.watchlistId,
                byWatchlist: {
                    [parsed.watchlistId]: parsed,
                },
            };
        }

        return {
            lastWatchlistId: parsed.lastWatchlistId || null,
            byWatchlist: parsed.byWatchlist || {},
        };
    } catch (error) {
        console.warn('[Watchlist] Failed to read saved chart selection', error);

        return {
            lastWatchlistId: null,
            byWatchlist: {},
        };
    }
};

const writeStoredSelection = (selection) => {
    if (!canUseStorage()) return;

    try {
        window.localStorage.setItem(SELECTION_STORAGE_KEY, JSON.stringify(selection));
    } catch (error) {
        console.warn('[Watchlist] Failed to save chart selection', error);
    }
};

export function useWatchlistLogic(props) {
    // ---------------------------------------------------------------------------
    // 1. Dependency Injections
    // ---------------------------------------------------------------------------
    const {
        getLivePrice: getMarketLivePrice,
        allAvailableSymbols,
        getSymbolCategory,
        formatPrice,
        formatChangePercent
    } = useMarketStore();

    const {
        startBrokerPriceFeed,
        stopBrokerPriceFeed,
        getBrokerLivePrice,
        isLoading: isBrokerPriceLoading,
    } = useBrokerLivePrices();

    const {
        chartContainer,
        chartIntervals,
        currentInterval: currentChartInterval,
        loadChart,
        changeInterval: changeChartInterval,
        persistChart,
        destroyChart,
    } = useTradingView();

    // ---------------------------------------------------------------------------
    // 2. Selection & State
    // ---------------------------------------------------------------------------
    const selectedItem = ref(null);
    const selectedSymbol = ref(null);
    const selectedWatchlistId = ref(null);
    const isPriceLoading = computed(() => isBrokerPriceLoading.value);

    // ---------------------------------------------------------------------------
    // 3. Normalization & Filtering
    // ---------------------------------------------------------------------------
    const normalizedWatchlists = computed(() => {
        return Array.isArray(props.watchlists) ? props.watchlists : (props.watchlists?.data || []);
    });

    const allItems = computed(() => {
        const items = normalizedWatchlists.value.flatMap(wl =>
            (wl.items || []).map(item => ({
                ...item,
                watchlistName: wl.name,
                watchlistId: wl.id
            }))
        );

        return items.sort((a, b) => {
            if (a.is_pinned && !b.is_pinned) return -1;
            if (!a.is_pinned && b.is_pinned) return 1;
            return new Date(b.created_at) - new Date(a.created_at);
        });
    });

    const filteredItems = computed(() => {
        return allItems.value.filter(item => item.watchlistId === selectedWatchlistId.value);
    });

    const selectedSymbolType = computed(() => selectedItem.value?.type || null);
    const selectedChartSymbol = computed(() => canonicalSymbol(selectedItem.value) || selectedSymbol.value);

    // ---------------------------------------------------------------------------
    // 4. Helpers
    // ---------------------------------------------------------------------------
    const resolveSymbol = (item) => {
        if (!item) return '';
        if (typeof item === 'string') return item;
        if (typeof item.symbol === 'object' && item.symbol?.symbol) return item.symbol.symbol;
        if (typeof item.symbol === 'string') return item.symbol;
        return '';
    };

    const displaySymbol = (item) => item?.display_symbol || resolveSymbol(item);
    const canonicalSymbol = (item) => item?.canonical_symbol || resolveSymbol(item);
    const hasBrokerSpec = (item) => ['synced', 'stale'].includes(item?.broker_spec_status);

    const getStoredSelectionForWatchlist = (watchlistId) => {
        if (!watchlistId) return null;
        return readStoredSelection().byWatchlist?.[watchlistId] || null;
    };

    const findItemFromStoredSelection = (selection, sourceItems = allItems.value) => {
        if (!selection) return null;

        const selectionSymbol = String(selection.symbol || '').toUpperCase();
        const selectionDisplaySymbol = String(selection.displaySymbol || '').toUpperCase();
        const selectionCanonicalSymbol = String(selection.canonicalSymbol || '').toUpperCase();

        return sourceItems.find(item => {
            const itemIdMatches = selection.itemId && String(item.id) === String(selection.itemId);
            const itemSymbol = String(resolveSymbol(item) || '').toUpperCase();
            const itemDisplaySymbol = String(displaySymbol(item) || '').toUpperCase();
            const itemCanonicalSymbol = String(canonicalSymbol(item) || '').toUpperCase();

            return itemIdMatches
                || (selectionSymbol && itemSymbol === selectionSymbol)
                || (selectionDisplaySymbol && itemDisplaySymbol === selectionDisplaySymbol)
                || (selectionCanonicalSymbol && itemCanonicalSymbol === selectionCanonicalSymbol);
        }) || null;
    };

    const persistSelection = (item) => {
        if (!item) return;

        const storedSelection = readStoredSelection();
        const watchlistId = item.watchlistId || selectedWatchlistId.value;

        if (!watchlistId) return;

        storedSelection.lastWatchlistId = watchlistId;
        storedSelection.byWatchlist[watchlistId] = {
            itemId: item.id || null,
            watchlistId,
            symbol: resolveSymbol(item),
            displaySymbol: displaySymbol(item),
            canonicalSymbol: canonicalSymbol(item),
            type: item.type || null,
            updatedAt: new Date().toISOString(),
        };

        writeStoredSelection(storedSelection);
    };

    const getLivePrice = (symbol, fallbackSymbol = null) => {
        const brokerPrice = getBrokerLivePrice(symbol, fallbackSymbol);

        if (brokerPrice) {
            return brokerPrice;
        }

        return getMarketLivePrice(symbol, fallbackSymbol);
    };

    const livePriceForItem = (item) => getLivePrice(displaySymbol(item), canonicalSymbol(item));

    const selectSymbol = (item, options = {}) => {
        const sym = resolveSymbol(item);
        if (!sym) return;

        selectedItem.value = item;
        selectedSymbol.value = sym;

        if (options.persist !== false) {
            persistSelection(item);
        }
    };

    // ---------------------------------------------------------------------------
    // 5. Actions (Delegated)
    // ---------------------------------------------------------------------------
    const actions = useWatchlistActions(normalizedWatchlists, selectedWatchlistId);

    // ---------------------------------------------------------------------------
    // 6. Event Handlers & Watchers
    // ---------------------------------------------------------------------------

    const defaultWatchlistId = () => {
        const storedSelection = readStoredSelection();
        const savedWatchlistExists = storedSelection.lastWatchlistId
            && normalizedWatchlists.value.some(wl => String(wl.id) === String(storedSelection.lastWatchlistId));

        if (savedWatchlistExists) {
            return storedSelection.lastWatchlistId;
        }

        const myWatchlist = normalizedWatchlists.value.find(wl =>
            wl.name.toLowerCase() === 'my watchlist' || wl.name.toLowerCase() === 'watchlist'
        );

        return myWatchlist ? myWatchlist.id : normalizedWatchlists.value[0]?.id;
    };

    // Inisialisasi awal
    const init = () => {
        if (normalizedWatchlists.value.length > 0 && !selectedWatchlistId.value) {
            selectedWatchlistId.value = defaultWatchlistId();
        }

        if (allItems.value.length > 0 && !selectedSymbol.value) {
            const savedItem = findItemFromStoredSelection(
                getStoredSelectionForWatchlist(selectedWatchlistId.value),
                filteredItems.value
            );

            selectSymbol(savedItem || filteredItems.value[0] || allItems.value[0], { persist: false });
        }

        startBrokerPriceFeed(() => allItems.value, () => props.portfolio?.id);
    };

    // Inisialisasi awal saat data tersedia
    watch(normalizedWatchlists, (newList) => {
        if (newList.length > 0 && !selectedWatchlistId.value) {
            init();
        }
    }, { immediate: true });

    watch(allItems, (items) => {
        if (items.length > 0) {
            startBrokerPriceFeed(() => allItems.value, () => props.portfolio?.id);

            if (!selectedSymbol.value) {
                init();
            }
        }
    }, { deep: false });

    // Auto-load chart saat symbol dan container TradingView sama-sama siap.
    // Pada refresh awal, selected symbol bisa sudah ada sebelum ChartPanel expose ref container.
    // Watch kedua dependency ini supaya chart tetap dimuat begitu container mount.
    watch([selectedChartSymbol, chartContainer], async ([newSymbol, container]) => {
        if (!newSymbol || !container) return;

        await nextTick();
        await loadChart(newSymbol);
    }, { immediate: true, flush: 'post' });

    // Sync selection saat watchlist berpindah.
    // Pakai item terakhir di watchlist itu kalau ada, bukan selalu item pertama.
    watch(selectedWatchlistId, (newId) => {
        if (!newId || filteredItems.value.length === 0) return;

        if (selectedItem.value?.watchlistId === newId) {
            persistSelection(selectedItem.value);
            return;
        }

        const savedItem = findItemFromStoredSelection(
            getStoredSelectionForWatchlist(newId),
            filteredItems.value
        );

        selectSymbol(savedItem || filteredItems.value[0]);
    });

    const stopPriceFeed = () => {
        persistChart();
        destroyChart();
        stopBrokerPriceFeed();
    };

    return {
        // State
        selectedItem,
        selectedSymbol,
        selectedChartSymbol,
        selectedWatchlistId,
        selectedSymbolType,
        currentChartInterval,
        chartIntervals,
        allItems,
        allAvailableSymbols,
        normalizedWatchlists,
        filteredItems,
        isPriceLoading,
        chartContainer,

        // Methods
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
        stopPriceFeed,
        ...actions
    };
}
