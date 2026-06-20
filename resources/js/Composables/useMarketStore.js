import { computed, reactive } from 'vue';
import { useMt5 } from './useMt5';
import { usePriceFeed } from './usePriceFeed';
import { useFormatter } from './useFormatter';

/** 
 * Centralized Market Store (Singleton)
 * Menggabungkan data dari MT5 (WebSockets) dan API Price Feed.
 */
const state = reactive({
    initialized: false
});

export function useMarketStore() {
    const { isConnected, symbols: mt5Symbols, symbolPrice: getMt5Price } = useMt5();
    const { prices: apiPrices, getPriceData: getApiPrice, getSymbolCategory } = usePriceFeed();
    const { formatPrice, formatChangePercent } = useFormatter();

    const normalizeSymbol = (symbol) => typeof symbol === 'string' ? symbol.toUpperCase() : '';

    const priceFromMt5 = (symbol) => {
        if (!isConnected.value || !symbol) return null;

        const mt5Data = getMt5Price(symbol);
        if (!mt5Data) return null;

        return {
            price: parseFloat(mt5Data.bid),
            change: 0,
            source: 'mt5',
            data: mt5Data
        };
    };

    const priceFromApi = (symbol) => {
        if (!symbol) return null;

        const apiData = getApiPrice(symbol);
        if (!apiData || !apiData.price) return null;

        return {
            price: apiData.price,
            change: apiData.changePercent24h,
            source: 'api',
            data: apiData
        };
    };

    /**
     * RESOURCE UTAMA: Mengambil harga gabungan dari sumber tercepat (MT5 > API).
     * Broker exact symbol dicoba dulu, lalu fallback canonical symbol bila tersedia.
     */
    const getLivePrice = (symbol, fallbackSymbol = null) => {
        const exact = normalizeSymbol(symbol);
        const fallback = normalizeSymbol(fallbackSymbol);
        const candidates = [...new Set([exact, fallback].filter(Boolean))];

        for (const candidate of candidates) {
            const mt5Price = priceFromMt5(candidate);
            if (mt5Price) return mt5Price;
        }

        for (const candidate of candidates) {
            const apiPrice = priceFromApi(candidate);
            if (apiPrice) return apiPrice;
        }

        return { price: null, change: 0, source: 'none' };
    };

    /**
     * Menghasilkan daftar seluruh simbol yang saat ini tersedia dari MT5
     */
    const allAvailableSymbols = computed(() => {
        return mt5Symbols.value || [];
    });

    return {
        // Data
        mt5Connected: isConnected,
        allAvailableSymbols,
        
        // Actions
        getLivePrice,
        getSymbolCategory,
        
        // Formatters
        formatPrice,
        formatChangePercent
    };
}
