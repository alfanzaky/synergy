import { computed } from 'vue';

const toUpperSymbol = (value) => String(value ?? '').toUpperCase().trim();

export function useManualTradeSymbolOptions({ symbolSpecsExact, symbolCatalog }) {
    return computed(() => {
        const options = [];
        const seen = new Set();

        const pushSpec = (value, spec, fallbackSource, fallbackLabel, portfolioScope = 0) => {
            const symbol = toUpperSymbol(value);

            if (!symbol) {
                return;
            }

            const isManual = spec?.source === 'manual';
            const source = isManual ? 'manual_spec' : fallbackSource;
            const sourceLabel = isManual ? 'Manual specs' : fallbackLabel;
            const key = `${source}:${portfolioScope}:${symbol}`;

            if (seen.has(key)) {
                return;
            }

            seen.add(key);

            options.push({
                value: symbol,
                label: symbol,
                canonical_symbol: spec?.canonical_symbol ?? symbol,
                source,
                source_label: sourceLabel,
                has_specs: true,
                spec_id: spec?.id ?? null,
                portfolio_id: spec?.portfolio_id ?? null,
                portfolio_scope: portfolioScope,
                tick_size: spec?.tick_size ?? null,
                tick_value: spec?.tick_value ?? null,
                confidence: isManual ? 'manual' : (spec?.confidence ?? 'synced'),
            });
        };

        Object.entries(symbolSpecsExact.value?.global ?? {}).forEach(([value, spec]) => {
            pushSpec(value, spec, 'global_spec', 'Global specs', 0);
        });

        Object.entries(symbolSpecsExact.value?.portfolio ?? {}).forEach(([portfolioScope, group]) => {
            Object.entries(group ?? {}).forEach(([value, spec]) => {
                pushSpec(value, spec, 'broker_spec', 'Broker specs', portfolioScope);
            });
        });

        symbolCatalog.value.forEach((catalogSymbol) => {
            const symbol = toUpperSymbol(catalogSymbol?.symbol);

            if (!symbol || options.some((option) => toUpperSymbol(option.value) === symbol)) {
                return;
            }

            options.push({
                value: symbol,
                label: catalogSymbol?.name ? `${symbol} - ${catalogSymbol.name}` : symbol,
                canonical_symbol: symbol,
                source: 'master_symbol',
                source_label: 'Catalog',
                has_specs: false,
                spec_id: null,
                portfolio_id: null,
                portfolio_scope: null,
                tick_size: null,
                tick_value: null,
                confidence: 'catalog',
            });
        });

        return options.sort((a, b) => {
            const priority = {
                broker_spec: 0,
                manual_spec: 0,
                global_spec: 1,
                master_symbol: 2,
            };

            return (priority[a.source] ?? 9) - (priority[b.source] ?? 9)
                || String(a.value).localeCompare(String(b.value));
        });
    });
}

