import { ref, watch, unref, onBeforeUnmount } from 'vue';
import axios from 'axios';

export function useSymbolSearch(options = {}) {
    const searchQuery = ref('');
    const searchResults = ref([]);
    const isSearching = ref(false);
    const selectedSymbolItem = ref(null);

    let debounceTimer = null;
    let requestId = 0;

    const portfolioId = options.portfolioId || null;

    const normalize = (value) => String(value || '').trim().toUpperCase();

    const clearDebounce = () => {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
            debounceTimer = null;
        }
    };

    const resetSearch = () => {
        clearDebounce();

        searchQuery.value = '';
        searchResults.value = [];
        selectedSymbolItem.value = null;
    };

    const performSearch = async (query = '') => {
        const currentRequestId = ++requestId;
        const currentPortfolioId = unref(portfolioId);

        isSearching.value = true;

        try {
            const response = await axios.get(route('symbols.broker-search'), {
                params: {
                    query,
                    portfolio_id: currentPortfolioId,
                    limit: 50,
                },
            });

            if (currentRequestId !== requestId) {
                return;
            }

            const items = Array.isArray(response.data)
                ? response.data
                : (response.data.data || []);

            searchResults.value = items;

            const normalizedQuery = normalize(query);

            const exactMatch = normalizedQuery
                ? items.find((item) => {
                    return normalize(item.symbol) === normalizedQuery
                        || normalize(item.display_symbol) === normalizedQuery
                        || normalize(item.symbol_key) === normalizedQuery
                        || normalize(item.canonical_symbol) === normalizedQuery;
                })
                : null;

            selectedSymbolItem.value = exactMatch || null;
        } catch (error) {
            if (currentRequestId !== requestId) {
                return;
            }

            console.error('Broker symbol search error:', error);
            searchResults.value = [];
            selectedSymbolItem.value = null;
        } finally {
            if (currentRequestId === requestId) {
                isSearching.value = false;
            }
        }
    };

    watch(searchQuery, (newVal) => {
        clearDebounce();

        debounceTimer = setTimeout(() => {
            performSearch(newVal);
        }, 300);
    });

    onBeforeUnmount(() => {
        clearDebounce();
    });

    return {
        searchQuery,
        searchResults,
        isSearching,
        selectedSymbolItem,
        performSearch,
        resetSearch,
    };
}