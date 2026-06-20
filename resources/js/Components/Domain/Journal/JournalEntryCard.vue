<script setup>
import { Link } from '@inertiajs/vue3';
import { useFormatter } from '@/Composables/useFormatter';

const props = defineProps({
    entry: {
        type: Object,
        required: true,
    },
});

const { formatDateTime: formatDate } = useFormatter();

const entryTypeLabel = (type) => ({
    trade_review: 'Trade Review',
    daily_note: 'Daily Review',
    free_note: 'Free Note',
}[type] || 'Journal Note');

const entryTypeClass = (type) => ({
    trade_review: 'bg-indigo-50 text-indigo-700 ring-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-300 dark:ring-indigo-500/20',
    daily_note: 'bg-emerald-50 text-emerald-700 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20',
    free_note: 'bg-amber-50 text-amber-700 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20',
}[type] || 'bg-slate-100 text-slate-700 ring-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-700');

const disciplineClass = (score) => {
    if (score == null) {
        return 'text-slate-400 dark:text-slate-500';
    }

    if (score >= 8) {
        return 'text-emerald-600 dark:text-emerald-400';
    }

    if (score >= 5) {
        return 'text-amber-600 dark:text-amber-400';
    }

    return 'text-rose-600 dark:text-rose-400';
};

const tradeDirectionClass = (type) => type === 'buy'
    ? 'text-emerald-600 dark:text-emerald-400'
    : 'text-rose-600 dark:text-rose-400';
</script>

<template>
    <article
        class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700"
    >
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-widest ring-1"
                        :class="entryTypeClass(entry.type)"
                    >
                        {{ entryTypeLabel(entry.type) }}
                    </span>
                    <span class="text-xs font-bold text-slate-400 dark:text-slate-500">
                        {{ formatDate(entry.entry_date) }}
                    </span>
                    <span
                        v-if="entry.screenshot_url"
                        class="rounded-full bg-slate-100 px-2 py-1 text-[10px] font-black uppercase tracking-widest text-slate-500 dark:bg-slate-800 dark:text-slate-300"
                    >
                        Screenshot
                    </span>
                </div>

                <h3 class="mt-3 truncate text-lg font-black text-slate-950 dark:text-white">
                    {{ entry.title || 'Untitled review' }}
                </h3>

                <p v-if="entry.lesson || entry.content" class="mt-2 line-clamp-2 text-sm leading-6 text-slate-600 dark:text-slate-400">
                    {{ entry.lesson || entry.content }}
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2 text-xs font-bold text-slate-500 dark:text-slate-400">
                    <span v-if="entry.trade" class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 dark:bg-slate-800">
                        <span :class="tradeDirectionClass(entry.trade.type)">
                            {{ entry.trade.type === 'buy' ? 'Buy' : 'Sell' }}
                        </span>
                        <span>{{ entry.trade.symbol }}</span>
                    </span>
                    <span v-if="entry.session" class="rounded-full bg-slate-100 px-3 py-1.5 dark:bg-slate-800">
                        {{ entry.session }} session
                    </span>
                    <span v-if="entry.emotion" class="rounded-full bg-slate-100 px-3 py-1.5 dark:bg-slate-800">
                        Emotion: {{ entry.emotion }}
                    </span>
                    <span class="rounded-full bg-slate-100 px-3 py-1.5 dark:bg-slate-800">
                        Discipline:
                        <strong :class="disciplineClass(entry.discipline_score)">
                            {{ entry.discipline_score !== null ? `${entry.discipline_score}/10` : '—' }}
                        </strong>
                    </span>
                </div>

                <div v-if="entry.mistake_tags?.length" class="mt-3 flex flex-wrap gap-1.5">
                    <span
                        v-for="tag in entry.mistake_tags"
                        :key="tag"
                        class="rounded-full bg-rose-50 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"
                    >
                        {{ tag }}
                    </span>
                </div>
            </div>

            <div class="flex shrink-0 flex-col gap-2 sm:flex-row lg:flex-col">
                <Link
                    :href="route('journal.edit', entry.id)"
                    class="inline-flex h-10 items-center justify-center rounded-2xl border border-slate-200 px-4 text-xs font-black uppercase tracking-widest text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                >
                    Open review
                </Link>
                <Link
                    v-if="entry.trade"
                    :href="route('trades.history', { symbol: entry.trade.symbol })"
                    class="inline-flex h-10 items-center justify-center rounded-2xl bg-slate-100 px-4 text-xs font-black uppercase tracking-widest text-slate-700 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                >
                    Related trades
                </Link>
            </div>
        </div>
    </article>
</template>
