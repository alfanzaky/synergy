<script setup>
import FilterBar from '@/Components/Shared/FilterBar.vue';
import PrimaryButton from '@/Components/Common/PrimaryButton.vue';
import { Link } from '@inertiajs/vue3';
import { DatabaseZap, Plus } from 'lucide-vue-next';

defineProps({
    portfolio: {
        type: Object,
        default: null,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    fields: {
        type: Array,
        default: () => [],
    },
});

defineEmits(['apply', 'reset']);
</script>

<template>
    <div class="sticky -top-6 z-30 -mx-6 -mt-6 mb-8 flex h-[72px] items-center justify-between border-b border-gray-100 bg-white/70 px-4 shadow-[0_1px_3px_rgba(0,0,0,0.05)] backdrop-blur-xl transition-all duration-300 dark:border-slate-800 dark:bg-slate-950/70 sm:px-6">
        <div class="flex min-w-0 items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 shadow-lg shadow-indigo-100 dark:shadow-indigo-950/30">
                <DatabaseZap class="h-5 w-5 text-white" :stroke-width="2.5" />
            </div>
            <div class="min-w-0">
                <h1 class="truncate text-sm font-bold leading-none text-gray-900 dark:text-white">
                    Symbol Center
                </h1>
                <p class="mt-1.5 text-[10px] font-bold uppercase leading-none tracking-widest text-gray-400 dark:text-slate-500">
                    Broker Contract Specs Health
                </p>
            </div>
        </div>

        <div v-if="portfolio" class="flex shrink-0 items-center gap-3">
            <PrimaryButton
                :href="route('symbols.specs.create', { portfolio_id: portfolio.id })"
                variant="secondary"
            >
                <Plus class="h-4 w-4" :stroke-width="2.5" />
                <span>Add Manual Spec</span>
            </PrimaryButton>

            <PrimaryButton
                :href="route('sync.index', { portfolio_id: portfolio.id })"
                variant="outline"
            >
                MT5 Sync
            </PrimaryButton>

            <FilterBar
                :fields="fields"
                :initial-filters="filters"
                @apply="$emit('apply', $event)"
                @reset="$emit('reset')"
            />
        </div>
    </div>
</template>
