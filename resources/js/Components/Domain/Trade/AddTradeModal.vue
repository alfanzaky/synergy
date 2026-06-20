<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import Modal from '@/Components/Common/Modal.vue';
import ManualTradeForm from '@/Components/Domain/Trade/ManualTradeForm.vue';
import { useManualTradeSymbolOptions } from '@/Composables/useManualTradeSymbolOptions';

defineProps({
    show: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close']);
const page = usePage();

const portfolios = computed(() => page.props.portfolios || []);
const defaultPortfolioId = computed(() => page.props.currentPortfolio?.id ?? portfolios.value[0]?.id ?? null);
const symbolSpecsExact = computed(() => page.props.symbolSpecsExact ?? { portfolio: {}, global: {} });
const symbolCatalog = computed(() => page.props.symbolCatalog ?? []);
const symbolOptions = useManualTradeSymbolOptions({ symbolSpecsExact, symbolCatalog });

const close = () => emit('close');
</script>

<template>
    <Modal :show="show" @close="close" maxWidth="3xl">
        <div class="px-6 py-8 sm:px-7 sm:py-9">
            <div class="mb-6 flex items-start justify-between gap-4">
                <div class="max-w-xl">
                    <p class="text-[10px] font-black uppercase tracking-[0.3em] text-indigo-600 dark:text-indigo-400">Manual Entry</p>
                    <h2 class="mt-3 text-xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-2xl">Log a manual trade</h2>
                    <p class="mt-2 text-sm font-medium leading-relaxed text-gray-500 dark:text-slate-400">
                        Fast capture with broker-aware symbol suggestions when this page provides them.
                    </p>
                </div>

                <button
                    @click="close"
                    class="rounded-2xl bg-gray-100 p-3 text-gray-400 transition-colors hover:bg-gray-200 hover:text-gray-600 dark:bg-slate-800 dark:text-slate-500 dark:hover:bg-slate-700 dark:hover:text-slate-300"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <ManualTradeForm
                :portfolios="portfolios"
                :defaultPortfolioId="defaultPortfolioId"
                :symbolOptions="symbolOptions"
                compact
                submitLabel="Submit Trade"
                cancelLabel="Close"
                @cancel="close"
                @success="close"
            />
        </div>
    </Modal>
</template>
