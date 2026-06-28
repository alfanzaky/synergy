import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useManualTradeForm } from '@/Composables/useManualTradeForm';

/**
 * Canonicalise a broker symbol string by stripping common broker suffixes.
 * e.g. "XAUUSD.M" → "XAUUSD", "EURUSDPRO" → "EURUSD"
 *
 * @param {string} symbol
 * @returns {string}
 */
export function canonicalizeSymbol(symbol) {
    return String(symbol)
        .toUpperCase()
        .replace(/[._-](M|PRO|I|C|ECN|RAW|STP|STD)$/i, '')
        .replace(/(M|C)$/i, '');
}

/**
 * Resolve the best-matching symbol spec for a given symbol + portfolio.
 * Priority: exact portfolio → exact global → canonical portfolio → canonical global → legacy.
 *
 * @param {string|null}  symbol
 * @param {string|number|null} portfolioId
 * @param {{
 *   symbolSpecs: Object,
 *   symbolSpecsExact: { portfolio: Object, global: Object },
 *   symbolSpecsCanonical: { portfolio: Object, global: Object },
 * }} specs
 * @returns {Object|null}
 */
export function resolveSymbolSpec(symbol, portfolioId, { symbolSpecs, symbolSpecsExact, symbolSpecsCanonical }) {
    if (!symbol) { return null; }

    const symbolKey = symbol.toUpperCase();
    const canonical = canonicalizeSymbol(symbolKey);
    const scope = String(portfolioId ?? '');

    return symbolSpecsExact?.portfolio?.[scope]?.[symbolKey]
        || symbolSpecsExact?.global?.[symbolKey]
        || symbolSpecsCanonical?.portfolio?.[scope]?.[canonical]
        || symbolSpecsCanonical?.global?.[canonical]
        || symbolSpecs?.[symbolKey]
        || null;
}

/**
 * Build the symbol options list from all spec sources.
 *
 * @param {{
 *   symbolSpecs: Object,
 *   symbolSpecsExact: { portfolio: Object, global: Object },
 * }} specs
 * @returns {Array}
 */
export function buildSymbolOptions({ symbolSpecs, symbolSpecsExact }) {
    const options = [];
    const seen = new Set();

    const push = (value, spec, source, sourceLabel, portfolioScope = 0) => {
        if (!value || seen.has(`${source}:${portfolioScope}:${value}`)) { return; }

        seen.add(`${source}:${portfolioScope}:${value}`);
        options.push({
            value,
            label: value,
            canonical_symbol: spec?.canonical_symbol ?? value,
            source,
            source_label: sourceLabel,
            has_specs: true,
            spec_id: spec?.id ?? null,
            portfolio_id: spec?.portfolio_id ?? null,
            portfolio_scope: portfolioScope,
            tick_size: spec?.tick_size ?? null,
            tick_value: spec?.tick_value ?? null,
            confidence: spec?.confidence ?? 'synced',
        });
    };

    Object.entries(symbolSpecsExact?.global ?? {}).forEach(([v, spec]) => push(v, spec, 'global_spec', 'Global specs', 0));

    Object.entries(symbolSpecsExact?.portfolio ?? {}).forEach(([scope, group]) => {
        Object.entries(group ?? {}).forEach(([v, spec]) => push(v, spec, 'broker_spec', 'Broker specs', scope));
    });

    return options.sort((a, b) => {
        const priority = { broker_spec: 0, global_spec: 1 };
        return (priority[a.source] ?? 9) - (priority[b.source] ?? 9)
            || String(a.value).localeCompare(String(b.value));
    });
}

/**
 * Estimate net PnL for a closed trade.
 * Returns null if inputs are incomplete.
 *
 * @param {{
 *   status: string,
 *   type: 'buy'|'sell',
 *   entry_price: string|number,
 *   exit_price: string|number,
 *   volume: string|number,
 *   commission: string|number,
 *   swap: string|number,
 * }} trade
 * @param {Object|null} spec  Symbol spec with tick_size & tick_value
 * @returns {number|null}
 */
export function estimatePnl(trade, spec) {
    if (trade.status !== 'closed') { return null; }

    const entry = Number(trade.entry_price);
    const exit  = Number(trade.exit_price);
    const volume = Number(trade.volume);
    const commission = Number(trade.commission) || 0;
    const swap = Number(trade.swap) || 0;

    if (!entry || !exit || !volume) { return null; }

    if (spec) {
        const diff = trade.type === 'buy' ? exit - entry : entry - exit;
        const ticks = diff / spec.tick_size;
        const gross = ticks * spec.tick_value * volume;
        return gross - commission + swap;
    }

    // Fallback: naive 1:1 ratio
    const naiveGross = trade.type === 'buy'
        ? (exit - entry) * volume
        : (entry - exit) * volume;
    return naiveGross - commission + swap;
}

/**
 * Main composable for the Trade Create page.
 * Orchestrates form state, symbol resolution, PnL estimation, and submit gating.
 *
 * @param {{
 *   portfolios: Array,
 *   symbolSpecs: Object,
 *   symbolSpecsExact: Object,
 *   symbolSpecsCanonical: Object,
 * }} pageProps
 * @returns {{
 *   form, hasPortfolios, selectedPortfolio, errorMessages, redirectHint, submit,
 *   defaultPortfolioId, symbolOptions, currentSpec, submitDisabled, estimatedPnl,
 *   portfolioOptions,
 * }}
 */
export function useTradeCreatePage(pageProps) {
    const page = usePage();

    const defaultPortfolioId = computed(
        () => page.props.currentPortfolio?.id ?? pageProps.portfolios[0]?.id ?? null
    );

    const {
        form,
        hasPortfolios,
        selectedPortfolio,
        errorMessages,
        redirectHint,
        submit,
    } = useManualTradeForm(
        {
            portfolios: pageProps.portfolios,
            defaultPortfolioId: defaultPortfolioId.value,
        },
        {
            success: () => {},
            cancel: () => {},
        }
    );

    /** Formatted options array for the portfolio <Select> component */
    const portfolioOptions = computed(() =>
        pageProps.portfolios.map(p => ({ value: p.id, label: p.name }))
    );

    /** All symbol options built from available specs */
    const symbolOptions = computed(() =>
        buildSymbolOptions({
            symbolSpecs: pageProps.symbolSpecs,
            symbolSpecsExact: pageProps.symbolSpecsExact,
        })
    );

    /** Best-matching spec for the currently selected symbol + portfolio */
    const currentSpec = computed(() =>
        resolveSymbolSpec(form.symbol, form.portfolio_id, {
            symbolSpecs: pageProps.symbolSpecs,
            symbolSpecsExact: pageProps.symbolSpecsExact,
            symbolSpecsCanonical: pageProps.symbolSpecsCanonical,
        })
    );

    /** Whether the submit button should be disabled */
    const submitDisabled = computed(() =>
        form.processing
        || (form.status === 'closed' && form.symbol && !currentSpec.value && !form.use_fallback_estimate)
    );

    /** Live-estimated net PnL (null when incomplete or trade is open) */
    const estimatedPnl = computed(() => estimatePnl(form, currentSpec.value));

    return {
        form,
        hasPortfolios,
        selectedPortfolio,
        errorMessages,
        redirectHint,
        submit,
        defaultPortfolioId,
        portfolioOptions,
        symbolOptions,
        currentSpec,
        submitDisabled,
        estimatedPnl,
    };
}
