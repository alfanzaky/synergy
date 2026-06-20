<script setup>
import { computed } from 'vue';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({}),
    },
});

const totalEntriesCount = computed(() => props.stats.total_entries ?? 0);
const tradeReviewsCount = computed(() => props.stats.trade_reviews_count ?? 0);
const dailyNotesCount = computed(() => props.stats.daily_notes_count ?? 0);
const avgDiscipline = computed(() => props.stats.avg_discipline != null ? `${props.stats.avg_discipline}/10` : '—');
const topMistake = computed(() => props.stats.top_mistake || '—');

const summaryCards = computed(() => [
    {
        label: 'Total entries',
        value: totalEntriesCount.value,
        helper: 'All journal records',
    },
    {
        label: 'Trade reviews',
        value: tradeReviewsCount.value,
        helper: 'Closed trades reviewed',
    },
    {
        label: 'Daily reviews',
        value: dailyNotesCount.value,
        helper: 'Process review notes',
    },
    {
        label: 'Avg discipline',
        value: avgDiscipline.value,
        helper: 'Self-rated execution',
    },
    {
        label: 'Top mistake',
        value: topMistake.value,
        helper: 'Most repeated tag',
    },
]);
</script>

<template>
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <div
            v-for="card in summaryCards"
            :key="card.label"
            class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
        >
            <p class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">
                {{ card.label }}
            </p>
            <p class="mt-4 truncate text-2xl font-black text-slate-950 dark:text-white" :title="String(card.value)">
                {{ card.value }}
            </p>
            <p class="mt-1 text-xs font-semibold text-slate-500 dark:text-slate-400">
                {{ card.helper }}
            </p>
        </div>
    </div>
</template>
