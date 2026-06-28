import { usePage } from '@inertiajs/vue3';

export function useFormatter() {
    const fallbackDisplayTimezone = 'Asia/Jakarta';

    const ensureString = (s) => {
        if (typeof s === 'string') return s.toUpperCase();
        if (s && typeof s === 'object' && s.symbol) return s.symbol.toUpperCase();
        return '';
    };

    const displayTimezone = (explicitTimezone = null) => {
        if (explicitTimezone) return explicitTimezone;

        try {
            const page = usePage();
            return page?.props?.currentPortfolio?.display_timezone
                || page?.props?.auth?.user?.display_timezone
                || fallbackDisplayTimezone;
        } catch (_) {
            return fallbackDisplayTimezone;
        }
    };

    const formatPrice = (price, symbol, type = null) => {
        if (!price && price !== 0) return '—';
        const p = parseFloat(price);
        const sym = ensureString(symbol);
        let fractionDigits = 2;

        if (type === 'forex' || (sym.length === 6 && !type)) {
            fractionDigits = sym.includes('JPY') ? 3 : 5;
        } else if (type === 'crypto' || sym.endsWith('USD')) {
            if (p < 0.0001) fractionDigits = 8;
            else if (p < 1) fractionDigits = 6;
            else if (p < 100) fractionDigits = 4;
            else fractionDigits = 2;
        } else if (type === 'metal') {
            fractionDigits = p < 100 ? 3 : 2;
        } else if (type === 'commodity' || type === 'index') {
            fractionDigits = 2;
        }

        return p.toLocaleString('en-US', {
            minimumFractionDigits: fractionDigits,
            maximumFractionDigits: fractionDigits
        });
    };

    const normalizedCurrencyCode = (currencyCode = 'USD') => {
        const code = ensureString(currencyCode) || 'USD';
        return code.length === 3 ? code : 'USD';
    };

    const zeroDecimalCurrencies = new Set([
        'BIF', 'CLP', 'DJF', 'GNF', 'IDR', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF',
    ]);

    const currencyLocale = (currencyCode) => {
        if (currencyCode === 'IDR') return 'id-ID';
        return 'en-US';
    };

    const fractionDigitsForCurrency = (currencyCode) => (
        zeroDecimalCurrencies.has(currencyCode) ? 0 : 2
    );

    const formatCurrency = (value, currencyCode = 'USD') => {
        if (value === null || value === undefined || isNaN(value)) return '-';
        const code = normalizedCurrencyCode(currencyCode);
        const fractionDigits = fractionDigitsForCurrency(code);

        return new Intl.NumberFormat(currencyLocale(code), {
            style: 'currency',
            currency: code,
            minimumFractionDigits: fractionDigits,
            maximumFractionDigits: fractionDigits,
        }).format(value);
    };

    const formatDateTime = (dateStr, options = {}) => {
        if (!dateStr) return '-';
        const { timeZone, ...formatOptions } = options;
        const defaultOptions = {
            year: 'numeric', month: 'short', day: 'numeric',
            hour: '2-digit', minute: '2-digit',
            hour12: false,
            timeZone: displayTimezone(timeZone),
            ...formatOptions
        };
        return new Date(dateStr).toLocaleString('en-US', defaultOptions);
    };

    const formatChangePercent = (val) => {
        if (val === null || val === undefined) return '0.00%';
        const v = parseFloat(val);
        const prefix = v >= 0 ? '+' : '';
        return `${prefix}${v.toFixed(2)}%`;
    };

    const formatNumber = (val, decimals = 2) => {
        if (val === null || val === undefined) return '0';
        return parseFloat(val).toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    };

    const formatPnl = (pnl, currencyCode = 'USD') => {
        if (pnl === null || pnl === undefined || isNaN(pnl)) return '-';
        const v = parseFloat(pnl);
        const sign = v >= 0 ? '+' : '-';
        return `${sign}${formatCurrency(Math.abs(v), currencyCode)}`;
    };

    const formatVolume = (val) => formatNumber(val, 2);

    const formatDirection = (val) => (val ? String(val).toUpperCase() : 'TRADE');

    const formatTradeOptionLabel = (trade) => {
        if (!trade) return 'No trade selected';
        return `${trade.symbol} · ${formatDirection(trade.type)} · Vol ${formatVolume(trade.volume)} · #${trade.id}`;
    };

    return {
        formatPrice,
        formatCurrency,
        formatDateTime,
        formatChangePercent,
        formatNumber,
        formatPnl,
        formatVolume,
        formatDirection,
        formatTradeOptionLabel,
        ensureString,
        displayTimezone,
    };
}
