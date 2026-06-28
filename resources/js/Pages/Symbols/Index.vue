<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EmptySymbolPortfolioState from '@/Components/Domain/Symbols/EmptySymbolPortfolioState.vue';
import SymbolCenterHeader from '@/Components/Domain/Symbols/SymbolCenterHeader.vue';
import SymbolDetailsModal from '@/Components/Domain/Symbols/SymbolDetailsModal.vue';
import SymbolInventoryTable from '@/Components/Domain/Symbols/SymbolInventoryTable.vue';
import SymbolSpecAttentionBanner from '@/Components/Domain/Symbols/SymbolSpecAttentionBanner.vue';
import SymbolSummaryCards from '@/Components/Domain/Symbols/SymbolSummaryCards.vue';
import { useSymbolCenter } from '@/Composables/useSymbolCenter';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    portfolio: {
        type: Object,
        default: null,
    },
    symbolHealth: {
        type: Object,
        default: () => ({
            summary: {},
            symbols: {
                data: [],
                meta: null,
            },
        }),
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            status: '',
            used: '',
            page: 1,
            per_page: 50,
        }),
    },
});

const symbolFilterFields = [
    {
        key: 'search',
        label: 'Search symbol',
        type: 'text',
        placeholder: 'XAUUSD, EURUSD, GOLD...',
        default: '',
    },
    {
        key: 'status',
        label: 'Spec status',
        type: 'select',
        default: '',
        options: [
            { value: '', label: 'All statuses' },
            { value: 'synced', label: 'Synced' },
            { value: 'missing', label: 'Missing' },
            { value: 'stale', label: 'Stale' },
        ],
    },
    {
        key: 'used',
        label: 'Trade usage',
        type: 'select',
        default: '',
        options: [
            { value: '', label: 'All symbols' },
            { value: 'yes', label: 'Used in trades' },
            { value: 'no', label: 'No trades yet' },
        ],
    },
    {
        key: 'per_page',
        label: 'Rows per page',
        type: 'select',
        default: '50',
        options: [
            { value: '25', label: '25 rows' },
            { value: '50', label: '50 rows' },
            { value: '100', label: '100 rows' },
        ],
    },
];

const {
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
} = useSymbolCenter(props);
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Symbols" />
        <template #header>
            <SymbolCenterHeader
                :portfolio="portfolio"
                :filters="filters"
                :fields="symbolFilterFields"
                @apply="applySymbolFilters"
                @reset="resetSymbolFilters"
            />
        </template>
        <div class="space-y-6">
            <EmptySymbolPortfolioState v-if="!portfolio" />

            <template v-else>
                <SymbolSummaryCards
                    :summary="summary"
                    :pagination="symbolsPagination"
                />

                <SymbolSpecAttentionBanner
                    v-if="hasSpecAttention"
                    :portfolio="portfolio"
                />

                <SymbolInventoryTable
                    :portfolio="portfolio"
                    :symbols="symbols"
                    :symbols-payload="symbolsPayload"
                    :pagination="symbolsPagination"
                    @open="openSymbolDetails"
                />
            </template>
        </div>

        <SymbolDetailsModal
            :selected-symbol="selectedSymbol"
            :selected-spec="selectedSpec"
            :raw-payload-json="rawPayloadJson"
            :copied-payload="copiedPayload"
            @close="closeSymbolDetails"
            @copy-raw-payload="copyRawPayload"
        />
    </AuthenticatedLayout>
</template>
