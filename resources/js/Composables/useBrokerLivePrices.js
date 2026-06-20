import { reactive, ref, onUnmounted, unref } from 'vue';
import axios from 'axios';

const prices = reactive({});
const isLoading = ref(false);
let priceInterval = null;
let requestId = 0;

const normalize = (value) => String(value || '').trim().toUpperCase();

const unique = (values) => [...new Set(values.map(normalize).filter(Boolean))];

const symbolCandidatesFromItem = (item) => {
    if (!item) return [];

    const rawSymbol = typeof item.symbol === 'object'
        ? item.symbol?.symbol
        : item.symbol;

    return unique([
        item.display_symbol,
        rawSymbol,
        item.symbol_key,
        item.canonical_symbol,
        item.api_ticker,
    ]);
};

const resolvePortfolioId = (portfolioId) => {
    if (typeof portfolioId === 'function') {
        return portfolioId();
    }

    return unref(portfolioId);
};

const applyPrices = (payload = {}) => {
    Object.entries(payload).forEach(([symbol, value]) => {
        const key = normalize(symbol);
        if (!key || !value) return;

        prices[key] = {
            symbol: value.symbol || key,
            matchedSymbol: value.matched_symbol || value.symbol || key,
            canonicalSymbol: value.canonical_symbol || null,
            price: value.price ?? null,
            bid: value.bid ?? null,
            ask: value.ask ?? null,
            last: value.last ?? null,
            spread: value.spread ?? null,
            changePercent24h: value.change ?? null,
            source: value.source || 'mt5',
            sourceLabel: value.source_label || value.source || 'Broker Live',
            isStale: Boolean(value.is_stale),
            quotedAt: value.quoted_at || null,
            raw: value.raw || null,
        };
    });
};

export function useBrokerLivePrices() {
    const fetchBrokerPrices = async (items = [], portfolioId = null) => {
        const symbols = unique(items.flatMap(symbolCandidatesFromItem));

        if (symbols.length === 0) {
            isLoading.value = false;
            return;
        }

        const currentRequestId = ++requestId;
        isLoading.value = true;

        try {
            const response = await axios.get(route('symbols.live-prices'), {
                params: {
                    symbols: symbols.join(','),
                    portfolio_id: resolvePortfolioId(portfolioId),
                },
            });

            if (currentRequestId !== requestId) return;

            applyPrices(response.data?.prices || {});
        } catch (error) {
            if (currentRequestId === requestId) {
                console.error('Broker live price error:', error);
            }
        } finally {
            if (currentRequestId === requestId) {
                isLoading.value = false;
            }
        }
    };

    const startBrokerPriceFeed = (getItemsCallback, portfolioId = null) => {
        stopBrokerPriceFeed();

        const update = () => {
            const items = typeof getItemsCallback === 'function' ? getItemsCallback() : [];
            fetchBrokerPrices(Array.isArray(items) ? items : [], portfolioId);
        };

        update();
        priceInterval = setInterval(update, 5000);
    };

    const stopBrokerPriceFeed = () => {
        if (priceInterval) {
            clearInterval(priceInterval);
            priceInterval = null;
        }
    };

    const getBrokerLivePrice = (symbol, fallbackSymbol = null) => {
        const candidates = unique([symbol, fallbackSymbol]);

        for (const candidate of candidates) {
            const price = prices[candidate];

            if (price && price.price !== null) {
                return {
                    price: price.price,
                    change: price.changePercent24h,
                    source: price.source,
                    sourceLabel: price.sourceLabel,
                    isStale: price.isStale,
                    data: price,
                };
            }
        }

        return null;
    };

    onUnmounted(() => {
        stopBrokerPriceFeed();
    });

    return {
        prices,
        isLoading,
        fetchBrokerPrices,
        startBrokerPriceFeed,
        stopBrokerPriceFeed,
        getBrokerLivePrice,
    };
}
