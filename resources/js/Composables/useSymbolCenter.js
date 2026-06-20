import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const cleanParams = (params) => Object.entries(params).reduce((acc, [key, value]) => {
    if (value !== null && value !== undefined && value !== '') {
        acc[key] = value;
    }

    return acc;
}, {});

export function useSymbolCenter(props) {
    const selectedSymbol = ref(null);
    const copiedPayload = ref(false);

    const summary = computed(() => props.symbolHealth?.summary || {});
    const symbolsPayload = computed(() => props.symbolHealth?.symbols || { data: [], meta: null });

    const symbols = computed(() => {
        if (Array.isArray(symbolsPayload.value)) {
            return symbolsPayload.value;
        }

        return symbolsPayload.value?.data || [];
    });

    const symbolsPagination = computed(() => symbolsPayload.value?.meta || {
        current_page: 1,
        last_page: 1,
        per_page: props.filters?.per_page || 50,
        total: symbols.value.length,
        links: [],
    });

    const hasSpecAttention = computed(() => (summary.value.missing_specs || 0) > 0 || (summary.value.stale_specs || 0) > 0);
    const selectedSpec = computed(() => selectedSymbol.value?.spec || null);

    const rawPayloadJson = computed(() => {
        const payload = selectedSpec.value?.raw_payload;

        if (!payload) {
            return null;
        }

        try {
            return JSON.stringify(payload, null, 2);
        } catch (error) {
            return String(payload);
        }
    });

    const applySymbolFilters = (filters) => {
        router.get(route('symbols.index'), cleanParams({
            portfolio_id: props.portfolio?.id,
            ...filters,
            page: 1,
        }), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const resetSymbolFilters = () => {
        router.get(route('symbols.index'), cleanParams({
            portfolio_id: props.portfolio?.id,
            per_page: 50,
            page: 1,
        }), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const openSymbolDetails = (symbol) => {
        selectedSymbol.value = symbol;
        copiedPayload.value = false;
    };

    const closeSymbolDetails = () => {
        selectedSymbol.value = null;
        copiedPayload.value = false;
    };

    const copyRawPayload = async () => {
        if (!rawPayloadJson.value) {
            return;
        }

        try {
            await navigator.clipboard.writeText(rawPayloadJson.value);
            copiedPayload.value = true;

            window.setTimeout(() => {
                copiedPayload.value = false;
            }, 1600);
        } catch (error) {
            copiedPayload.value = false;
        }
    };

    return {
        selectedSymbol,
        copiedPayload,
        summary,
        symbolsPayload,
        symbols,
        symbolsPagination,
        hasSpecAttention,
        selectedSpec,
        rawPayloadJson,
        applySymbolFilters,
        resetSymbolFilters,
        openSymbolDetails,
        closeSymbolDetails,
        copyRawPayload,
    };
}
