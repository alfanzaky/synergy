import { ref, reactive, onUnmounted } from 'vue';

const prices = reactive({});
const isLoading = ref(true);
let priceInterval = null;
let isFirstLoad = true;
let activeConsumers = 0;

/**
 * Composable untuk mengelola pengambilan harga live.
 */
export function usePriceFeed() {
    activeConsumers++;

    onUnmounted(() => {
        activeConsumers--;
        if (activeConsumers <= 0 && priceInterval) {
            clearInterval(priceInterval);
            priceInterval = null;
        }
    });

    /**
     * Helper untuk memastikan kita selalu bekerja dengan string simbol uppercase
     */
    const ensureString = (s) => {
        if (typeof s === 'string') return s.toUpperCase();
        if (s && typeof s === 'object' && s.symbol) return s.symbol.toUpperCase();
        return '';
    };

    // =========================================================================
    // FETCHER PER TIPE ASET (Semua via Backend Proxy)
    // =========================================================================

    /**
     * Fetch harga crypto via backend (CoinLayer → fallback Binance)
     * Response: { success: true, rates: { BTCUSD: 95000 } }
     */
    const fetchCryptoPrices = async (symbols = []) => {
        try {
            const filtered = symbols.map(s => ensureString(s)).filter(Boolean);
            if (filtered.length === 0) return;

            const res = await fetch(`/symbols/prices?type=crypto&symbols=${filtered.join(',')}`);
            if (!res.ok) return;

            const data = await res.json();
            if (!data.success || !data.rates) return;

            Object.entries(data.rates).forEach(([ticker, val]) => {
                const price = typeof val === 'object' ? val.price : val;
                const change = typeof val === 'object' ? val.change : 0;
                if (price && price > 0) {
                    prices[ticker] = {
                        price: parseFloat(price),
                        changePercent24h: parseFloat(change || 0),
                    };
                }
            });
        } catch (e) {
            console.error('Crypto fetch error:', e);
        }
    };

    /**
     * Fetch harga saham via backend (Yahoo Finance / MarketStack)
     */
    const fetchStockPrices = async (symbols = []) => {
        try {
            const filtered = symbols.map(s => ensureString(s)).filter(Boolean);
            if (filtered.length === 0) return;

            const res = await fetch(`/symbols/prices?type=stock&symbols=${filtered.join(',')}`);
            if (!res.ok) return;

            const data = await res.json();
            if (!data.data) return;

            data.data.forEach(item => {
                // Support multiple fields: close, price, last
                const price = item.price ?? item.close ?? item.last;
                const change = item.change ?? 0;
                if (item.symbol && price !== undefined && price !== null) {
                    prices[item.symbol] = {
                        price: parseFloat(price),
                        changePercent24h: parseFloat(change || 0),
                    };
                }
            });
        } catch (e) {
            console.error('Stock fetch error:', e);
        }
    };

    /**
     * Fetch harga komoditas via backend (Yahoo Finance / MarketStack)
     */
    const fetchCommodityPrices = async (symbols = []) => {
        try {
            const filtered = symbols.map(s => ensureString(s)).filter(Boolean);
            if (filtered.length === 0) return;

            const res = await fetch(`/symbols/prices?type=commodity&symbols=${filtered.join(',')}`);
            if (!res.ok) return;

            const data = await res.json();
            if (!data.data) return;

            data.data.forEach(item => {
                const price = item.price ?? item.close ?? item.last;
                const change = item.change ?? 0;
                if (item.symbol && price !== undefined && price !== null) {
                    prices[item.symbol] = {
                        price: parseFloat(price),
                        changePercent24h: parseFloat(change || 0),
                    };
                }
            });
        } catch (e) {
            console.error('Commodity fetch error:', e);
        }
    };

    /**
     * Fetch harga logam mulia via backend (MarketStack)
     * Response: { success: true, rates: { XAUUSD: 2350 } }
     */
    const fetchMetalPrices = async (symbols = []) => {
        try {
            const filtered = symbols.map(s => ensureString(s)).filter(Boolean);
            if (filtered.length === 0) return;

            const res = await fetch(`/symbols/prices?type=metal&symbols=${filtered.join(',')}`);
            if (!res.ok) return;

            const data = await res.json();
            if (!data.success || !data.rates) return;

            Object.entries(data.rates).forEach(([sym, val]) => {
                const price = typeof val === 'object' ? val.price : val;
                const change = typeof val === 'object' ? val.change : 0;
                if (price && price > 0) {
                    prices[sym] = {
                        price: parseFloat(price),
                        changePercent24h: parseFloat(change || 0),
                    };
                }
            });
        } catch (e) {
            console.error('Metal fetch error:', e);
        }
    };

    /**
     * Fetch harga forex via backend (ExchangeRate-Host)
     * Response: { success: true, rates: { EURUSD: 1.085 } }
     */
    const fetchForexPrices = async (symbols = []) => {
        try {
            const filtered = symbols.map(s => ensureString(s)).filter(Boolean);
            if (filtered.length === 0) return;

            const res = await fetch(`/symbols/prices?type=forex&symbols=${filtered.join(',')}`);
            if (!res.ok) return;

            const data = await res.json();
            if (!data.success || !data.rates) return;

            Object.entries(data.rates).forEach(([ticker, val]) => {
                const price = typeof val === 'object' ? val.price : val;
                const change = typeof val === 'object' ? val.change : 0;
                if (price && price > 0) {
                    prices[ticker] = {
                        price: parseFloat(price),
                        changePercent24h: parseFloat(change || 0),
                    };
                }
            });
        } catch (e) {
            console.error('Forex fetch error:', e);
        }
    };

    // =========================================================================
    // PRICE FEED ORCHESTRATOR
    // =========================================================================

    /**
     * Mulai polling harga.
     * @param {Function} getItemsCallback - Callback yang mengembalikan array item watchlist.
     *   Setiap item harus memiliki: { symbol: 'BTCUSD', type: 'crypto' }
     */
    const startPriceFeed = (getItemsCallback) => {
        // Bersihkan interval yang ada jika sudah berjalan (cegah duplikasi)
        if (priceInterval) {
            clearInterval(priceInterval);
            priceInterval = null;
        }

        const update = async () => {
            const items = getItemsCallback();
            if (!items || !Array.isArray(items) || items.length === 0) return;

            // Kelompokkan simbol berdasarkan tipe aset dari backend
            const grouped = {
                crypto: [],
                stock: [],
                commodity: [],
                metal: [],
                forex: [],
                index: []
            };

                items.forEach(item => {
                    const type = item.type || 'unknown';
                    let symbol = item.symbol?.symbol || item.symbol || '';
                    if (!symbol) return;

                    // Hilangkan suffix broker (.m, .pro, dll) agar sesuai dengan ticker provider (OKX/Yahoo)
                    symbol = symbol.split(/[\._]/)[0];
                    const s = symbol.toUpperCase();
                    // Daftar override: meskipun metadata bilang forex/unknown, kita tahu ini crypto
                    const knownCrypto = ['BTC', 'ETH', 'SOL', 'XRP', 'ADA', 'DOT', 'DOGE', 'LTC', 'LINK'];
                    const isKnownCrypto = knownCrypto.some(c => s.includes(c));

                    if (isKnownCrypto || type === 'crypto') {
                        grouped.crypto.push(symbol);
                    } else if (grouped[type]) {
                        grouped[type].push(symbol);
                    } else {
                        // Fallback: coba klasifikasi otomatis dari nama simbol
                        if (s.includes('XAU') || s.includes('XAG')) {
                            grouped.metal.push(symbol);
                        } else if (s.endsWith('USD') && s.length <= 10) {
                            grouped.crypto.push(symbol);
                        } else if (s.length === 6) {
                            grouped.forex.push(symbol);
                        } else {
                            grouped.stock.push(symbol);
                        }
                    }
                });

            // Jalankan semua fetcher secara paralel
            const fetchers = [];
            if (grouped.crypto.length > 0)    fetchers.push(fetchCryptoPrices(grouped.crypto));
            if (grouped.stock.length > 0)     fetchers.push(fetchStockPrices(grouped.stock));
            if (grouped.commodity.length > 0) fetchers.push(fetchCommodityPrices(grouped.commodity));
            if (grouped.metal.length > 0)     fetchers.push(fetchMetalPrices(grouped.metal));
            if (grouped.forex.length > 0)     fetchers.push(fetchForexPrices(grouped.forex));
            if (grouped.index.length > 0)     fetchers.push(fetchStockPrices(grouped.index)); // Index uses Yahoo Stock endpoint

            await Promise.allSettled(fetchers);

            // Set loading false setelah fetch pertama selesai
            if (isFirstLoad) {
                isLoading.value = false;
                isFirstLoad = false;
            }
        };

        update();
        // Polling setiap 2 detik untuk menyelaraskan dengan real-time chart
        priceInterval = setInterval(update, 2000);
    };

    const stopPriceFeed = () => {
        if (priceInterval) {
            clearInterval(priceInterval);
            priceInterval = null;
        }
    };

    // =========================================================================
    // HELPERS
    // =========================================================================

    /**
     * Menentukan kategori simbol berdasarkan item.type dari backend (prioritas)
     * atau fallback ke deteksi string.
     */
    const getSymbolCategory = (symbol, type = null) => {
        const s = ensureString(symbol);
        if (!s) return { label: 'Unknown', color: 'bg-gray-50 text-gray-600', dot: 'bg-gray-500' };

        // Prioritas: gunakan type dari backend jika tersedia
        if (type) {
            const typeMap = {
                crypto:    { label: 'Crypto',    color: 'bg-orange-50 text-orange-600', dot: 'bg-orange-500' },
                metal:     { label: 'Metal',     color: 'bg-amber-50 text-amber-600',   dot: 'bg-amber-500' },
                forex:     { label: 'Forex',     color: 'bg-blue-50 text-blue-600',     dot: 'bg-blue-500' },
                stock:     { label: 'Stock',     color: 'bg-emerald-50 text-emerald-600', dot: 'bg-emerald-500' },
                commodity: { label: 'Commodity', color: 'bg-rose-50 text-rose-600',     dot: 'bg-rose-500' },
                index:     { label: 'Index',     color: 'bg-indigo-50 text-indigo-600', dot: 'bg-indigo-500' },
            };
            if (typeMap[type]) return typeMap[type];
        }

        // Fallback: deteksi berdasarkan nama simbol
        if (s.includes('XAU') || s.includes('XAG')) {
            return { label: 'Metal', color: 'bg-amber-50 text-amber-600', dot: 'bg-amber-500' };
        }
        if (['OIL', 'GAS', 'COPPER'].includes(s)) {
            return { label: 'Commodity', color: 'bg-rose-50 text-rose-600', dot: 'bg-rose-500' };
        }
        if (s.endsWith('USD') && s.length <= 10) {
            return { label: 'Crypto', color: 'bg-orange-50 text-orange-600', dot: 'bg-orange-500' };
        }
        if (s.length === 6) {
            return { label: 'Forex', color: 'bg-blue-50 text-blue-600', dot: 'bg-blue-500' };
        }
        if (s.length <= 5) {
            return { label: 'Stock', color: 'bg-emerald-50 text-emerald-600', dot: 'bg-emerald-500' };
        }
        return { label: 'Index', color: 'bg-indigo-50 text-indigo-600', dot: 'bg-indigo-500' };
    };

    /**
     * Ambil data harga untuk simbol tertentu
     */
    const getPriceData = (symbol) => {
        const s = ensureString(symbol);
        return prices[s] || { price: null, changePercent24h: 0 };
    };

    return {
        prices,
        isLoading,
        startPriceFeed,
        stopPriceFeed,
        getSymbolCategory,
        getPriceData
    };
}
