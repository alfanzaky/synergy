import { ref, reactive, computed, watch, onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * useMt5.js - Global Persistent MT5 Store (V3 - Audit Ready)
 * 
 * Versi ini mengimplementasikan Arsitektur Terminal Profesional:
 * 1. Global Singleton State (Module Scope) - Data tetap ada saat pindah halaman.
 * 2. Channel Partitioning (Phase 3) - Memisahkan Prices, Account, dan Trades.
 * 3. Atomic Sequencer (Phase 4) - Menjamin integritas paket data (no stale updates).
 * 4. RAF Throttling - Optimasi render untuk high-frequency price ticks.
 */

// ── 1. Global Singleton State (Module Scope) ────────────────────────
// State ini hidup selama aplikasi SPA aktif, tidak hancur saat navigasi.
const connectionState = reactive({
    connected: false,
    timestamp: null,
    is_stale: false
});

const accountState = ref(null);
const positionsState = ref([]);
const pendingOrdersState = ref([]);
const symbolsState = ref([]);
const historyState = ref([]);
const priceVersion = ref(0); // Reactive trigger untuk Watchlist/Chart
const tradeEventTrigger = ref(0); // Reactive trigger untuk WebSocket trade events
const positionsMap = computed(() => {
    const map = new Map();
    positionsState.value.forEach(p => map.set(String(p.ticket), p));
    return map;
});

const symbolsMap = computed(() => {
    const map = new Map();
    symbolsState.value.forEach(s => {
        if (s.symbol) map.set(String(s.symbol).toUpperCase(), s);
    });
    return map;
});

// Meta state untuk tracking inisialisasi & sinkronisasi
const metaState = reactive({
    initialized: false,
    positionsReceivedViaWS: false,
    lastPriceSequence: 0,
    lastAccountSequence: 0,
    lastTradeSequence: 0,
});

// Singleton flag untuk mencegah multiple WebSocket listeners
let isListenerActive = false;

// RAF Buffer
let pendingPricePayload = null;
let rafId = null;

export function useMt5() {
    const page = usePage();

    /** --- 2. Sequencer & Consistency Logic --- */

    /**
     * Data Sequencer: Menjamin urutan data per kategori.
     * Mencegah data lama menimpa data baru akibat latensi jaringan/job.
     */
    const isValidSequence = (payload, type = 'price') => {
        const seq = payload?.broker_sequence || 0;
        if (seq <= 0) return true;

        const seqKey = type === 'price' ? 'lastPriceSequence' :
            (type === 'account' ? 'lastAccountSequence' : 'lastTradeSequence');

        if (seq < metaState[seqKey]) {
            console.warn(`useMt5: Discarding stale ${type} packet (seq: ${seq}, last: ${metaState[seqKey]})`);
            return false;
        }

        metaState[seqKey] = seq;
        return true;
    };

    /**
     * Sinkronkan state lokal dengan data dari Inertia Props (Cold Start/Reset).
     */
    const syncWithProps = () => {
        const mt5Data = page.props.mt5 ?? null;
        if (!mt5Data) return;

        if (mt5Data.account) accountState.value = mt5Data.account;
        if (mt5Data.positions) positionsState.value = mt5Data.positions;
        if (mt5Data.pending_orders) pendingOrdersState.value = mt5Data.pending_orders;
        if (mt5Data.symbols) symbolsState.value = mt5Data.symbols;
        if (mt5Data.history) historyState.value = mt5Data.history;

        metaState.initialized = true;
    };

    /** --- 3. WebSocket Listener Management --- */

    const setupListener = (portfolioId) => {
        if (!portfolioId || !window.Echo) return;

        const portfolioKey = `portfolio-${portfolioId}`;

        // Jangan buat listener jika sudah aktif untuk portfolio yang sama
        if (isListenerActive === portfolioKey) return;

        // Cleanup jika ganti portfolio
        if (isListenerActive) {
            console.log(`useMt5: 🏃 Leaving channels for ${isListenerActive}`);
            window.Echo.leave(`${isListenerActive}-prices`);
            window.Echo.leave(`${isListenerActive}-account`);
            window.Echo.leave(`${isListenerActive}-trades`);
            metaState.lastPriceSequence = 0;
            metaState.lastAccountSequence = 0;
            metaState.lastTradeSequence = 0;
        }

        console.log(`useMt5: Joining partitioned channels for: ${portfolioKey}`);
        isListenerActive = portfolioKey;

        // 1. Channel Harga (High Frequency)
        window.Echo.private(`${portfolioKey}-prices`)
            .listen('.mt5.updated', (e) => {
                const payload = e.payload;
                if (!isValidSequence(payload, 'price')) return;

                connectionState.connected = true;
                connectionState.is_stale = false;
                connectionState.timestamp = new Date().toISOString();

                pendingPricePayload = payload.symbols || payload;
                if (!rafId) {
                    rafId = requestAnimationFrame(() => {
                        symbolsState.value = pendingPricePayload;
                        priceVersion.value++;
                        rafId = null;
                        pendingPricePayload = null;
                    });
                }
            });

        // 2. Channel Akun (Medium Frequency)
        window.Echo.private(`${portfolioKey}-account`)
            .listen('.mt5.updated', (e) => {
                const payload = e.payload;
                if (!isValidSequence(payload, 'account')) return;

                connectionState.connected = true;
                connectionState.is_stale = false;
                connectionState.timestamp = new Date().toISOString();

                const accountData = payload.account || payload;
                if (accountState.value) {
                    accountState.value = { ...accountState.value, ...accountData };
                } else {
                    accountState.value = accountData;
                }
            });

        // 3. Channel Transaksi (Event Based)
        window.Echo.private(`${portfolioKey}-trades`)
            .listen('.mt5.updated', (e) => {
                const payload = e.payload;
                if (!isValidSequence(payload, 'trades')) return;

                connectionState.connected = true;
                connectionState.is_stale = false;
                connectionState.timestamp = new Date().toISOString();

                const tradeData = payload.trades || payload;
                if (tradeData.positions) {
                    positionsState.value = tradeData.positions;
                }
                if (tradeData.pending_orders) {
                    pendingOrdersState.value = tradeData.pending_orders;
                }
                if (tradeData.history) {
                    historyState.value = tradeData.history;
                }
                metaState.positionsReceivedViaWS = true;
                tradeEventTrigger.value++;
            });
    };

    // ── 4. Lifecycle & Reactivity ────────────────────────────────────────

    // Inisialisasi saat composable dipanggil
    if (!metaState.initialized) {
        syncWithProps();
    }

    // Auto-setup listener & sync on portfolio change
    watch(() => page.props.currentPortfolio?.id, (newId) => {
        if (newId) {
            setupListener(newId);
            syncWithProps();
        }
    }, { immediate: true });

    // Sync manual jika props mt5 berubah dari Inertia
    watch(() => page.props.mt5, (newData) => {
        if (newData) syncWithProps();
    });

    /** --- 5. Exported State & API --- */

    return {
        // Legacy mt5 object for backward compatibility
        mt5: reactive({
            connected: computed(() => connectionState.connected),
            timestamp: computed(() => connectionState.timestamp),
            account: computed(() => accountState.value),
            positions: computed(() => positionsState.value),
            symbols: computed(() => symbolsState.value),
            history: computed(() => historyState.value),
            is_stale: computed(() => connectionState.is_stale),
            initialized: computed(() => metaState.initialized),
        }),

        isConnected: computed(() => connectionState.connected === true),
        account: computed(() => accountState.value),
        positions: computed(() => positionsState.value),
        symbols: computed(() => symbolsState.value),
        history: computed(() => historyState.value),
        lastSync: computed(() => connectionState.timestamp),
        floatingPnl: computed(() => positionsState.value.reduce((sum, p) => sum + (parseFloat(p.profit) || 0), 0)),

        // Tambahkan properti live untuk reaktivitas dashboard
        liveBalance: computed(() => accountState.value?.balance ?? null),
        liveCredit: computed(() => accountState.value?.credit ?? null),
        liveEquity: computed(() => accountState.value?.equity ?? null),

        priceVersion,
        positionByTicket: (ticket) => positionsMap.value.get(String(ticket)) ?? null,
        symbolPrice: (symbol) => symbolsMap.value.get(String(symbol).toUpperCase()) ?? null,
        positionsReceivedViaWS: computed(() => metaState.positionsReceivedViaWS),
        pendingOrders: computed(() => pendingOrdersState.value),
        tradeEventTrigger: computed(() => tradeEventTrigger.value),
    };
}
