import { ref, watch } from 'vue';
import { useDarkMode } from './useDarkMode';

const STORAGE_PREFIX = 'ultrade:watchlist:tradingview';
const STATE_KEY = `${STORAGE_PREFIX}:state:v1`;
const SETTINGS_KEY = `${STORAGE_PREFIX}:settings:v1`;
const LAYOUTS_KEY = `${STORAGE_PREFIX}:layouts:v1`;
const SNAPSHOT_PREFIX = `${STORAGE_PREFIX}:snapshot`;

const DEFAULT_INTERVAL = '60';
const DEFAULT_TIMEZONE = 'Asia/Jakarta';
const DEFAULT_STYLE = '1';

const CHART_INTERVALS = [
    { value: '1', label: 'M1', description: '1 minute' },
    { value: '5', label: 'M5', description: '5 minutes' },
    { value: '15', label: 'M15', description: '15 minutes' },
    { value: '30', label: 'M30', description: '30 minutes' },
    { value: '60', label: 'H1', description: '1 hour' },
    { value: '240', label: 'H4', description: '4 hours' },
    { value: 'D', label: 'D1', description: '1 day' },
    { value: 'W', label: 'W1', description: '1 week' },
    { value: 'M', label: 'MN', description: '1 month' },
];

const canUseStorage = () => typeof window !== 'undefined' && Boolean(window.localStorage);

const readJson = (key, fallback = null) => {
    if (!canUseStorage()) return fallback;

    try {
        const raw = window.localStorage.getItem(key);
        return raw ? JSON.parse(raw) : fallback;
    } catch (error) {
        console.warn(`[TradingView] Failed to read ${key}`, error);
        return fallback;
    }
};

const writeJson = (key, value) => {
    if (!canUseStorage()) return;

    try {
        window.localStorage.setItem(key, JSON.stringify(value));
    } catch (error) {
        console.warn(`[TradingView] Failed to write ${key}`, error);
    }
};

const normalizeInterval = (interval) => {
    const value = String(interval || DEFAULT_INTERVAL).trim().toUpperCase();
    const match = CHART_INTERVALS.find(item => item.value === value);

    return match ? match.value : DEFAULT_INTERVAL;
};

const readSettings = () => readJson(SETTINGS_KEY, {});
const writeSettings = (settings) => writeJson(SETTINGS_KEY, settings || {});
const readLayouts = () => readJson(LAYOUTS_KEY, {});
const writeLayouts = (layouts) => writeJson(LAYOUTS_KEY, layouts || {});

/**
 * Composable untuk mengelola TradingView Advanced Chart Widget.
 *
 * Catatan penting:
 * - Widget publik TradingView berjalan di iframe, jadi aplikasi tidak bisa membaca,
 *   mengubah, atau menjamin persistence object drawing native TradingView.
 * - Yang bisa disimpan dengan aman dari sisi aplikasi: symbol terakhir, interval terakhir,
 *   theme, dan sebagian setting/layout jika API widget publik mengeksposnya.
 * - Jangan pasang overlay interaktif di atas chart untuk menggantikan drawing native,
 *   karena itu mengganggu drag, zoom, scroll, dan crosshair TradingView.
 */
export function useTradingView() {
    const chartContainer = ref(null);
    const currentInterval = ref(normalizeInterval(readJson(STATE_KEY, {})?.interval));
    const { isDark } = useDarkMode();
    let tvWidget = null;
    let currentSymbol = null;
    let currentTvSymbol = null;
    let currentTheme = null;
    let loadToken = 0;
    let tradingViewScriptPromise = null;

    // Peta simbol user internal → simbol teknis TradingView
    const tvSymbolMap = {
        'BTCUSD': 'BINANCE:BTCUSDT', 'BTCUSDT': 'BINANCE:BTCUSDT', 'BTC': 'BINANCE:BTCUSDT',
        'ETHUSD': 'BINANCE:ETHUSDT', 'ETHUSDT': 'BINANCE:ETHUSDT', 'ETH': 'BINANCE:ETHUSDT',
        'XRPUSD': 'BINANCE:XRPUSDT', 'XRP': 'BINANCE:XRPUSDT',
        'SOLUSD': 'BINANCE:SOLUSDT', 'SOL': 'BINANCE:SOLUSDT',
        'BNBUSD': 'BINANCE:BNBUSDT', 'BNB': 'BINANCE:BNBUSDT',
        'ADAUSD': 'BINANCE:ADAUSDT', 'ADA': 'BINANCE:ADAUSDT',
        'DOGEUSD': 'BINANCE:DOGEUSDT', 'DOGE': 'BINANCE:DOGEUSDT',
        'LTCUSD': 'BINANCE:LTCUSDT', 'LTC': 'BINANCE:LTCUSDT',
        'LINKUSD': 'BINANCE:LINKUSDT', 'LINK': 'BINANCE:LINKUSDT',
        'MATICUSD': 'BINANCE:MATICUSDT', 'MATIC': 'BINANCE:MATICUSDT',
        'DOTUSD': 'BINANCE:DOTUSDT', 'DOT': 'BINANCE:DOTUSDT',
        'ATOMUSD': 'BINANCE:ATOMUSDT', 'ATOM': 'BINANCE:ATOMUSDT',
        'NEARUSD': 'BINANCE:NEARUSDT', 'NEAR': 'BINANCE:NEARUSDT',
        'UNIUSD': 'BINANCE:UNIUSDT', 'UNI': 'BINANCE:UNIUSDT',
        'AVAXUSD': 'BINANCE:AVAXUSDT', 'AVAX': 'BINANCE:AVAXUSDT',
        'XAUUSD': 'OANDA:XAUUSD',
        'XAGUSD': 'OANDA:XAGUSD',
        'EURUSD': 'OANDA:EURUSD',
        'GBPUSD': 'OANDA:GBPUSD',
        'USDJPY': 'OANDA:USDJPY',
        'AUDUSD': 'OANDA:AUDUSD',
        'NZDUSD': 'OANDA:NZDUSD',
        'USDCAD': 'OANDA:USDCAD',
        'USDCHF': 'OANDA:USDCHF',
        'OILUSD': 'NYMEX:CL1!',
        'US30': 'DJ:DJI',
        'NAS100': 'NASDAQ:NDX',
        'SP500': 'SP:SPX',
        'GER40': 'XETR:DAX',
        'UK100': 'SPREADEX:UK100',
    };

    const normalizeSymbol = (symbol) => {
        if (!symbol) return '';

        if (typeof symbol === 'object' && symbol.symbol) {
            return String(symbol.symbol).trim();
        }

        return String(symbol).trim();
    };

    /**
     * Konversi simbol internal ke format TradingView (Exchange:Symbol)
     */
    const getTvSymbol = (symbol) => {
        const raw = normalizeSymbol(symbol);
        if (!raw) return '';

        const upper = raw.toUpperCase();
        return tvSymbolMap[upper] || upper;
    };

    const readState = () => readJson(STATE_KEY, {});

    const saveState = (nextState = {}) => {
        const normalizedState = { ...nextState };

        if (normalizedState.interval) {
            normalizedState.interval = normalizeInterval(normalizedState.interval);
            currentInterval.value = normalizedState.interval;
        }

        const state = {
            ...readState(),
            ...normalizedState,
            updatedAt: new Date().toISOString(),
        };

        writeJson(STATE_KEY, state);
        return state;
    };

    const snapshotKeyForSymbol = (tvSymbol) => `${SNAPSHOT_PREFIX}:${tvSymbol}`;
    const readSnapshot = (tvSymbol) => readJson(snapshotKeyForSymbol(tvSymbol), null);
    const writeSnapshot = (tvSymbol, snapshot) => {
        if (!tvSymbol || !snapshot) return;
        writeJson(snapshotKeyForSymbol(tvSymbol), snapshot);
    };

    const createSettingsAdapter = () => ({
        initialSettings: readSettings(),
        setValue: (key, value) => {
            const settings = readSettings();
            settings[key] = value;
            writeSettings(settings);
        },
        removeValue: (key) => {
            const settings = readSettings();
            delete settings[key];
            writeSettings(settings);
        },
    });

    const createSaveLoadAdapter = () => ({
        getAllCharts: () => {
            const layouts = readLayouts();

            return Promise.resolve(Object.values(layouts).map((layout) => ({
                id: layout.id,
                name: layout.name,
                symbol: layout.symbol,
                resolution: layout.resolution,
                timestamp: layout.timestamp,
            })));
        },
        removeChart: (chartId) => {
            const layouts = readLayouts();
            delete layouts[chartId];
            writeLayouts(layouts);

            return Promise.resolve();
        },
        saveChart: (chartData = {}) => {
            const id = chartData.id || `ultrade-watchlist-${currentTvSymbol || 'chart'}`;
            const content = typeof chartData.content === 'string'
                ? chartData.content
                : JSON.stringify(chartData.content || chartData);

            const layouts = readLayouts();
            layouts[id] = {
                ...chartData,
                id,
                content,
                name: chartData.name || 'Ultrade Watchlist Chart',
                symbol: chartData.symbol || currentTvSymbol,
                resolution: normalizeInterval(chartData.resolution || readState().interval || DEFAULT_INTERVAL),
                timestamp: Date.now(),
            };
            writeLayouts(layouts);

            return Promise.resolve(id);
        },
        getChartContent: (chartId) => {
            const layouts = readLayouts();
            return Promise.resolve(layouts[chartId]?.content || '');
        },
    });

    const ensureTradingViewScript = () => {
        if (typeof window === 'undefined') return Promise.resolve(false);
        if (window.TradingView) return Promise.resolve(true);
        if (tradingViewScriptPromise) return tradingViewScriptPromise;

        tradingViewScriptPromise = new Promise((resolve, reject) => {
            const existingScript = document.querySelector('script[data-ultrade-tradingview="true"]');

            if (existingScript) {
                existingScript.addEventListener('load', () => resolve(true), { once: true });
                existingScript.addEventListener('error', reject, { once: true });
                return;
            }

            const script = document.createElement('script');
            script.src = 'https://s3.tradingview.com/tv.js';
            script.async = true;
            script.dataset.ultradeTradingview = 'true';
            script.onload = () => resolve(true);
            script.onerror = reject;
            document.head.appendChild(script);
        });

        return tradingViewScriptPromise;
    };

    const getChartApi = () => {
        if (!tvWidget) return null;

        if (typeof tvWidget.activeChart === 'function') {
            return tvWidget.activeChart();
        }

        if (typeof tvWidget.chart === 'function') {
            return tvWidget.chart();
        }

        return null;
    };

    const persistCurrentWidgetLayout = () => {
        if (!tvWidget || typeof tvWidget.save !== 'function' || !currentTvSymbol) {
            return;
        }

        try {
            tvWidget.save((snapshot) => {
                writeSnapshot(currentTvSymbol, snapshot);
                saveState({
                    symbol: currentSymbol,
                    tvSymbol: currentTvSymbol,
                    interval: currentInterval.value,
                    theme: currentTheme,
                });
            });
        } catch (error) {
            console.warn('[TradingView] Failed to save chart layout snapshot', error);
        }
    };

    const subscribeToChartChanges = () => {
        if (!tvWidget || typeof tvWidget.onChartReady !== 'function') return;

        tvWidget.onChartReady(() => {
            const chart = getChartApi();

            saveState({
                symbol: currentSymbol,
                tvSymbol: currentTvSymbol,
                interval: currentInterval.value,
                style: readState().style || DEFAULT_STYLE,
                theme: currentTheme,
            });

            if (typeof tvWidget.subscribe === 'function') {
                try {
                    tvWidget.subscribe('onAutoSaveNeeded', persistCurrentWidgetLayout);
                } catch (error) {
                    console.warn('[TradingView] Auto-save subscription is unavailable', error);
                }
            }

            if (!chart) return;

            try {
                chart.onIntervalChanged?.().subscribe(null, (interval) => {
                    const normalizedInterval = normalizeInterval(interval || DEFAULT_INTERVAL);
                    currentInterval.value = normalizedInterval;
                    saveState({ interval: normalizedInterval });
                    persistCurrentWidgetLayout();
                });
            } catch (error) {
                console.warn('[TradingView] Interval subscription is unavailable', error);
            }

            try {
                chart.onSymbolChanged?.().subscribe(null, (symbolInfo) => {
                    const tvSymbol = symbolInfo?.ticker || symbolInfo?.full_name || symbolInfo?.name || currentTvSymbol;
                    saveState({ tvSymbol });
                    persistCurrentWidgetLayout();
                });
            } catch (error) {
                console.warn('[TradingView] Symbol subscription is unavailable', error);
            }
        });
    };

    const setWidgetSymbol = (tvSymbol, interval) => {
        const chart = getChartApi();
        if (!chart || typeof chart.setSymbol !== 'function') return false;

        try {
            chart.setSymbol(tvSymbol, normalizeInterval(interval || currentInterval.value || DEFAULT_INTERVAL));
            return true;
        } catch (error) {
            console.warn('[TradingView] Failed to switch symbol without reload', error);
            return false;
        }
    };

    const setWidgetInterval = (interval) => {
        const chart = getChartApi();
        const normalizedInterval = normalizeInterval(interval);

        if (!chart) return false;

        try {
            if (typeof chart.setResolution === 'function') {
                chart.setResolution(normalizedInterval);
                return true;
            }

            if (currentTvSymbol && typeof chart.setSymbol === 'function') {
                chart.setSymbol(currentTvSymbol, normalizedInterval);
                return true;
            }
        } catch (error) {
            console.warn('[TradingView] Failed to switch interval without reload', error);
        }

        return false;
    };

    const removeWidget = () => {
        persistCurrentWidgetLayout();

        if (tvWidget && typeof tvWidget.remove === 'function') {
            try {
                tvWidget.remove();
            } catch (error) {
                console.warn('[TradingView] Failed to remove widget cleanly', error);
            }
        }

        tvWidget = null;

        if (chartContainer.value) {
            chartContainer.value.innerHTML = '';
        }
    };

    const buildWidgetOptions = (tvSymbol, interval, theme) => {
        const state = readState();
        const savedSnapshot = readSnapshot(tvSymbol);
        const options = {
            autosize: true,
            symbol: tvSymbol,
            interval: normalizeInterval(interval),
            timezone: state.timezone || DEFAULT_TIMEZONE,
            theme,
            style: state.style || DEFAULT_STYLE,
            locale: 'en',
            toolbar_bg: theme === 'dark' ? '#0f172a' : '#f1f3f6',
            enable_publishing: false,
            allow_symbol_change: true,
            container_id: chartContainer.value.id || 'tv_chart_container',
            hide_side_toolbar: false,
            details: false,
            hotlist: false,
            calendar: false,
            save_image: false,
            withdateranges: true,
            client_id: 'ultrade.local',
            user_id: 'ultrade-watchlist-local-user',
            load_last_chart: true,
            auto_save_delay: 1,
            settings_adapter: createSettingsAdapter(),
            save_load_adapter: createSaveLoadAdapter(),
            disabled_features: [
                'header_resolutions',
            ],
            enabled_features: [
                'use_localstorage_for_settings',
                'drawing_templates',
                'header_saveload',
                'side_toolbar_in_fullscreen_mode',
            ],
            width: '100%',
            height: '100%',
        };

        if (savedSnapshot) {
            options.saved_data = savedSnapshot;
        }

        return options;
    };

    /**
     * Memuat widget TradingView ke dalam container.
     * Widget tidak di-rebuild saat symbol berubah selama API setSymbol tersedia,
     * supaya interaksi chart tetap native dan tidak tersumbat layer aplikasi.
     */
    const loadChart = async (symbol, options = {}) => {
        if (!chartContainer.value || !symbol) return;

        const token = ++loadToken;
        const tvSymbol = getTvSymbol(symbol);
        const state = readState();
        const interval = normalizeInterval(options.interval || state.interval || currentInterval.value || DEFAULT_INTERVAL);
        const theme = isDark.value ? 'dark' : 'light';

        currentInterval.value = interval;
        currentSymbol = normalizeSymbol(symbol);

        if (!tvSymbol) return;

        if (tvWidget && currentTheme === theme && !options.forceReload) {
            persistCurrentWidgetLayout();

            if (currentTvSymbol === tvSymbol || setWidgetSymbol(tvSymbol, interval)) {
                currentTvSymbol = tvSymbol;
                currentTheme = theme;
                saveState({
                    symbol: currentSymbol,
                    tvSymbol,
                    interval,
                    theme,
                });
                return;
            }
        }

        removeWidget();

        try {
            await ensureTradingViewScript();
        } catch (error) {
            console.error('[TradingView] Failed to load TradingView script', error);
            return;
        }

        if (token !== loadToken || !window.TradingView || !chartContainer.value) return;

        currentTvSymbol = tvSymbol;
        currentTheme = theme;

        tvWidget = new window.TradingView.widget(buildWidgetOptions(tvSymbol, interval, theme));
        subscribeToChartChanges();
        saveState({
            symbol: currentSymbol,
            tvSymbol,
            interval,
            theme,
        });
    };

    const changeInterval = async (interval) => {
        const normalizedInterval = normalizeInterval(interval);

        currentInterval.value = normalizedInterval;
        saveState({ interval: normalizedInterval });
        persistCurrentWidgetLayout();

        if (!tvWidget) return;

        if (setWidgetInterval(normalizedInterval)) {
            persistCurrentWidgetLayout();
            return;
        }

        if (currentSymbol) {
            await loadChart(currentSymbol, {
                interval: normalizedInterval,
                forceReload: true,
            });
        }
    };

    const persistChart = () => {
        persistCurrentWidgetLayout();
    };

    const destroyChart = () => {
        removeWidget();
    };

    // Watch for theme changes to reload chart, because TradingView theme cannot always
    // be toggled reliably inside the existing iframe widget.
    watch(isDark, () => {
        if (currentSymbol) {
            loadChart(currentSymbol, { interval: currentInterval.value });
        }
    });

    return {
        chartContainer,
        chartIntervals: CHART_INTERVALS,
        currentInterval,
        getTvSymbol,
        loadChart,
        changeInterval,
        persistChart,
        destroyChart,
    };
}
