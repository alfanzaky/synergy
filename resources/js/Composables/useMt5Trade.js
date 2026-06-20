import { computed, ref } from 'vue';
import { useMt5 } from '@/Composables/useMt5';
import { usePriceFeed } from '@/Composables/usePriceFeed';

/**
 * Composable untuk menangani logika bisnis Trade yang bersumber dari MT5.
 * Menggabungkan data DB (dari server) dengan data Live (dari WebSocket MT5)
 * untuk menghasilkan tampilan real-time yang akurat tanpa menunggu sinkronisasi DB.
 *
 * Performance Model:
 *   - positionByTicket: O(1) via Map (dibangun di useMt5)
 *   - getTradeView:     O(1) on cache hit (version belum berubah)
 *                       O(1) on cache miss (recompute satu trade saja)
 *   - RAF throttle di useMt5 memastikan priceVersion hanya increment 1x per frame
 *
 * @param {Ref<Object>} trades - Prop trades dari Inertia (format: { data: [] })
 * @param {Ref<Object>} pendingOrdersProp - Prop pendingOrders dari Inertia (format: { data: [] })
 */
export function useMt5Trade(trades, pendingOrdersProp = null) {
    const { positionByTicket, positions, symbolPrice, positionsReceivedViaWS, priceVersion, pendingOrders: wsPendingOrders } =
        useMt5({ listen: ['trades', 'prices'] });

    const { prices: feedPrices } = usePriceFeed();

    // ── Selected Symbol State (future TradingView integration) ──
    const selectedSymbol = ref(null);

    const selectSymbol = (symbol) => {
        selectedSymbol.value = symbol;
    };

    /**
     * Hybrid Table: Gabungkan posisi live MT5 + data DB.
     * Posisi MT5 yang belum ada di DB akan muncul sebagai "virtual trade".
     */
    const displayTrades = computed(() => {
        const dbTrades     = trades.value?.data || [];
        const livePositions = positions.value    || [];

        // Jika WebSocket belum pernah mengirim data trades, tampilkan semua DB trades as-is.
        if (!positionsReceivedViaWS.value) {
            return dbTrades;
        }

        const finalTrades          = [];
        const processedLiveTickets = new Set();

        // 1. Proses dbTrades: gabungkan dengan data live jika tersedia
        dbTrades.forEach(dbTrade => {
            const externalId = String(dbTrade.external_id);
            const livePos    = positionByTicket(externalId);

            if (dbTrade.status === 'open' && livePos) {
                finalTrades.push(dbTrade);
                processedLiveTickets.add(externalId);
            }
            // Trade terbuka di DB tapi tidak ada di MT5 → sudah tertutup, skip
        });

        // 2. Tambahkan virtual trades: livePositions yang belum ada di DB
        livePositions.forEach(livePos => {
            const ticket = String(livePos.ticket || livePos.position || livePos.id);
            if (!processedLiveTickets.has(ticket)) {
                finalTrades.push({
                    id:           `virtual-${ticket}`,
                    external_id:  ticket,
                    symbol:       livePos.symbol,
                    type:         livePos.type?.toLowerCase() || 'buy',
                    volume:       parseFloat(livePos.volume    || 0),
                    entry_price:  parseFloat(livePos.price_open || 0),
                    sl:           parseFloat(livePos.sl || livePos.SL || 0),
                    tp:           parseFloat(livePos.tp || livePos.TP || 0),
                    profit_loss:  parseFloat(livePos.profit    || 0),
                    opened_at:    new Date((livePos.time_open || Date.now() / 1000) * 1000).toISOString(),
                    status:       'open',
                    is_virtual:   true,
                    portfolio:    dbTrades.length > 0 ? dbTrades[0].portfolio : { name: 'MT5 Synced', currency: 'USD' },
                });
            }
        });

        return finalTrades;
    });

    // =========================================================================
    // Pending Orders: Gabungkan DB props + live WS data
    // WS data takes priority ketika sudah pernah menerima data via WebSocket.
    // =========================================================================

    /** Order type label mapping for display */
    const ORDER_TYPE_LABELS = {
        buy_limit: 'Buy Limit',
        sell_limit: 'Sell Limit',
        buy_stop: 'Buy Stop',
        sell_stop: 'Sell Stop',
        buy_stop_limit: 'Buy Stop Limit',
        sell_stop_limit: 'Sell Stop Limit',
    };

    const displayPendingOrders = computed(() => {
        const wsOrders = wsPendingOrders.value || [];

        // Jika WS sudah pernah mengirim data, gunakan WS data (source of truth)
        if (positionsReceivedViaWS.value && wsOrders.length > 0) {
            return wsOrders.map(o => ({
                ticket:        String(o.ticket || ''),
                symbol:        (o.symbol || '').toUpperCase(),
                type:          (o.type || '').toLowerCase(),
                type_label:    ORDER_TYPE_LABELS[(o.type || '').toLowerCase()] || o.type || '',
                volume:        parseFloat(o.volume || 0),
                price_order:   parseFloat(o.price_order || 0),
                price_current: parseFloat(o.price_current || 0),
                sl:            parseFloat(o.sl || 0),
                tp:            parseFloat(o.tp || 0),
                placed_at:     o.time_setup
                    ? new Date(o.time_setup * 1000).toISOString()
                    : (o.placed_at || null),
                is_live:       true,
            }));
        }

        // Fallback ke DB props jika WS belum aktif
        if (positionsReceivedViaWS.value && wsOrders.length === 0) {
            // WS aktif tapi tidak ada pending orders → kosong
            return [];
        }

        // Cold start: gunakan DB props
        const dbOrders = pendingOrdersProp?.value?.data || [];
        return dbOrders.map(o => ({
            ticket:        String(o.ticket || ''),
            symbol:        (o.symbol || '').toUpperCase(),
            type:          (o.type || '').toLowerCase(),
            type_label:    ORDER_TYPE_LABELS[(o.type || '').toLowerCase()] || o.type || '',
            volume:        parseFloat(o.volume || 0),
            price_order:   parseFloat(o.price_order || 0),
            price_current: parseFloat(o.price_current || 0),
            sl:            o.sl ? parseFloat(o.sl) : 0,
            tp:            o.tp ? parseFloat(o.tp) : 0,
            placed_at:     o.placed_at || null,
            is_live:       false,
        }));
    });

    // =========================================================================
    // Price / Position Helpers (Internal — dipakai oleh getTradeView)
    // =========================================================================

    const _getSL = (trade) => {
        const livePos = positionByTicket(trade.external_id);
        return livePos ? livePos.sl : trade.sl;
    };

    const _getTP = (trade) => {
        const livePos = positionByTicket(trade.external_id);
        return livePos ? livePos.tp : trade.tp;
    };

    const _getCurrentPrice = (trade) => {
        if (trade.status === 'closed') return trade.exit_price;

        const livePos = positionByTicket(trade.external_id);

        // Prioritas 1: Harga snapshot dari posisi MT5
        if (livePos?.price_current) return livePos.price_current;

        // Normalisasi simbol broker (BTCUSD.m → BTCUSD)
        const rawSymbol  = trade.symbol.trim().toUpperCase();
        const baseSymbol = rawSymbol.split(/[\._]/)[0];

        // Prioritas 2: Harga dari MT5 symbol feed
        const mt5Price = symbolPrice(rawSymbol) || symbolPrice(baseSymbol);
        if (mt5Price?.price || mt5Price?.bid) return mt5Price.price || mt5Price.bid;

        // Prioritas 3: Harga dari Watchlist Price Feed (polling fallback)
        const feedData = feedPrices[rawSymbol] || feedPrices[baseSymbol];
        if (feedData) return typeof feedData === 'object' ? feedData.price : feedData;

        return null;
    };

    const _getLiveProfit = (trade) => {
        const livePos = positionByTicket(trade.external_id);

        // Prioritas 1: Profit langsung dari MT5 WebSocket
        if (livePos) return parseFloat(livePos.profit);

        // Prioritas 2: Kalkulasi manual dari price feed
        if (trade.status === 'open' || trade.status === 'virtual') {
            const currentPrice = _getCurrentPrice(trade);
            if (currentPrice && trade.entry_price) {
                return trade.type.toLowerCase() === 'buy'
                    ? (currentPrice - trade.entry_price) * trade.volume
                    : (trade.entry_price - currentPrice) * trade.volume;
            }
        }

        // Fallback: data DB terakhir
        return Number(trade.profit_loss || 0);
    };

    /**
     * Get current market price for a pending order's symbol.
     * Used to calculate distance-to-market.
     */
    const _getOrderCurrentPrice = (order) => {
        if (order.price_current > 0) return order.price_current;

        const rawSymbol  = order.symbol.trim().toUpperCase();
        const baseSymbol = rawSymbol.split(/[\._]/)[0];

        const mt5Price = symbolPrice(rawSymbol) || symbolPrice(baseSymbol);
        if (mt5Price?.price || mt5Price?.bid) return mt5Price.price || mt5Price.bid;

        const feedData = feedPrices[rawSymbol] || feedPrices[baseSymbol];
        if (feedData) return typeof feedData === 'object' ? feedData.price : feedData;

        return null;
    };

    /**
     * Get the distance-to-market for a pending order (in price units).
     */
    const getOrderDistance = (order) => {
        const currentPrice = _getOrderCurrentPrice(order);
        if (!currentPrice || !order.price_order) return null;
        return Math.abs(currentPrice - order.price_order);
    };

    // =========================================================================
    // Per-Entity Memoization Cache
    //
    // Pattern: O(1) cache hit, O(1) cache miss (compute satu entity saja)
    //
    // Cara kerja:
    //   1. priceVersion di useMt5 diincrement setiap kali harga diupdate (via RAF)
    //   2. Cache entry menyimpan version saat entri dibuat
    //   3. Jika version cocok → return objek yang sama (no re-render)
    //   4. Jika version berbeda → recompute dan cache ulang
    //
    // Vs enrichedTrades computed (Array.map):
    //   computed map  → O(N) setiap tick, new array reference → semua baris re-render
    //   per-entity    → O(1) per baris, same object ref jika tidak berubah → DOM stabil
    // =========================================================================

    /** @type {Map<string, { version: number, data: object }>} */
    const tradeViewCache = new Map();

    /**
     * Dapatkan view yang sudah diperkaya untuk satu trade.
     * Cache diinvalidasi hanya saat priceVersion berubah (max 1x per animation frame).
     *
     * @param {object} trade - Item dari displayTrades
     * @returns {object} Trade dengan properti tambahan: _currentPrice, _liveProfit, _sl, _tp
     */
    const getTradeView = (trade) => {
        const currentVersion = priceVersion.value; // reactive — Vue track dependency ini
        const cached         = tradeViewCache.get(trade.id);

        if (cached?.version === currentVersion) {
            return cached.data; // cache hit: objek reference sama → DOM tidak berubah
        }

        // cache miss: recompute properti yang bergantung pada harga
        const data = {
            ...trade,
            _sl:           _getSL(trade),
            _tp:           _getTP(trade),
            _currentPrice: _getCurrentPrice(trade),
            _liveProfit:   _getLiveProfit(trade),
        };

        tradeViewCache.set(trade.id, { version: currentVersion, data });
        return data;
    };

    return {
        displayTrades,
        displayPendingOrders,
        getTradeView,
        getOrderDistance,
        selectedSymbol,
        selectSymbol,
    };
}



