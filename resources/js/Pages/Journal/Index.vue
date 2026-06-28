<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, Deferred } from '@inertiajs/vue3';
import FilterBar from '@/Components/Shared/FilterBar.vue';
import Pagination from '@/Components/Shared/Pagination.vue';
import { BookOpenText } from 'lucide-vue-next';
import JournalTopBar from '@/Components/Domain/Journal/JournalTopBar.vue';
import JournalStatsCards from '@/Components/Domain/Journal/JournalStatsCards.vue';
import JournalEntryCard from '@/Components/Domain/Journal/JournalEntryCard.vue';
import JournalSidebarWidgets from '@/Components/Domain/Journal/JournalSidebarWidgets.vue';
import UnreviewedTradesSidebar from '@/Components/Domain/Journal/UnreviewedTradesSidebar.vue';

const props = defineProps({
    entries: {
        type: Object,
        default: () => ({ data: [], meta: {}, links: [] }),
    },
    stats: {
        type: Object,
        default: () => ({}),
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    mistakeAnalytics: {
        type: Object,
        default: () => ({}),
    },
    unreviewedTrades: {
        type: Object,
        default: () => ({ data: [], meta: {}, links: [] }),
    },
});

const entryList = computed(() => props.entries?.data || []);
const activeView = computed(() => props.filters?.view || 'all');

const hasFilters = computed(() => Boolean(
    props.filters?.search
    || props.filters?.symbol
    || props.filters?.trade_type
    || props.filters?.date_from
    || props.filters?.date_to
));

const tabs = [
    { label: 'All reviews', value: 'all', helper: 'Everything you have written.' },
    { label: 'Trade reviews', value: 'trade_reviews', helper: 'Closed trade lessons.' },
    { label: 'Daily reviews', value: 'daily_notes', helper: 'Daily process notes.' },
    { label: 'Free notes', value: 'free_notes', helper: 'Ideas and observations.' },
    { label: 'Mistakes', value: 'mistakes', helper: 'Entries with mistake tags.' },
];

const journalFilterFields = [
    {
        key: 'search',
        label: 'Search',
        type: 'text',
        placeholder: 'Search title or notes',
    },
    {
        key: 'symbol',
        label: 'Symbol',
        type: 'text',
        placeholder: 'XAUUSD',
    },
    {
        key: 'trade_type',
        label: 'Direction',
        type: 'select',
        options: [
            { value: '', label: 'All directions' },
            { value: 'buy', label: 'Buy' },
            { value: 'sell', label: 'Sell' },
        ],
    },
    {
        key: 'date_from',
        label: 'From',
        type: 'date',
    },
    {
        key: 'date_to',
        label: 'To',
        type: 'date',
    },
];

const clearFiltersHref = computed(() => route('journal.index', { view: activeView.value }));

const activeTabCopy = computed(() => tabs.find((tab) => tab.value === activeView.value)?.helper || tabs[0].helper);

const entriesQueryParams = computed(() => {
    const q = { ...props.filters };
    delete q.page;
    return q;
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Trading Journal" />

        <template #header>
            <JournalTopBar
            title="Review Center"
            subtitle="Use this page to review closed trades, write daily process notes, and find the mistakes that keep repeating."
        >
            <template #actions>
                <div class="flex flex-wrap items-center gap-2">
                    <FilterBar
                        :fields="journalFilterFields"
                        :initialFilters="filters"
                        routeName="journal.index"
                    />
                    <Link
                        v-if="hasFilters"
                        :href="clearFiltersHref"
                        class="inline-flex h-10 items-center justify-center rounded-2xl border border-slate-200 px-4 text-xs font-black uppercase tracking-widest text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        Clear
                    </Link>

                    <span class="h-6 w-px bg-gray-200 dark:bg-slate-800 mx-1 hidden sm:inline-block"></span>

                    <Link
                        :href="route('journal.create', { type: 'free_note' })"
                        class="inline-flex h-11 items-center justify-center rounded-2xl border border-gray-200/80 bg-white/90 px-4 text-xs font-black uppercase tracking-widest text-slate-700 transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900/90 dark:text-slate-200 dark:hover:bg-slate-800"
                    >
                        Free note
                    </Link>
                    <Link
                        :href="route('journal.create', { type: 'daily_note' })"
                        class="inline-flex h-11 items-center justify-center rounded-2xl bg-indigo-600 px-5 text-xs font-black uppercase tracking-widest text-white transition hover:bg-indigo-700 shadow-sm"
                    >
                        Daily review
                    </Link>
                </div>
            </template>

            <template #subnav>
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap gap-2">
                        <Link
                            v-for="tab in tabs"
                            :key="tab.value"
                            :href="route('journal.index', { ...filters, view: tab.value })"
                            class="rounded-2xl px-4 py-2 text-xs font-black uppercase tracking-widest transition"
                            :class="activeView === tab.value || (tab.value === 'all' && !filters.view)
                                ? 'bg-indigo-600 text-white shadow-sm'
                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'"
                        >
                            {{ tab.label }}
                        </Link>
                    </div>

                    <!-- Mistake Analytics Inline -->
                    <Deferred data="mistakeAnalytics">
                        <template #fallback>
                            <div class="h-4 w-48 bg-slate-100 dark:bg-slate-800 animate-pulse rounded" />
                        </template>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-bold text-slate-500 dark:text-slate-400">
                            <template v-if="props.mistakeAnalytics?.most_frequent?.tag || props.mistakeAnalytics?.most_expensive?.tag || props.mistakeAnalytics?.by_symbol?.[0]?.symbol || props.mistakeAnalytics?.by_session?.[0]?.session">
                                <span v-if="props.mistakeAnalytics?.most_frequent?.tag">
                                    <span class="text-slate-400">Frequent:</span> 
                                    <span class="ml-1 text-slate-950 dark:text-white uppercase font-black">{{ props.mistakeAnalytics.most_frequent.tag }}</span>
                                </span>
                                <span v-if="props.mistakeAnalytics?.most_expensive?.tag">
                                    <span class="text-slate-400">Costly:</span> 
                                    <span class="ml-1 text-rose-600 dark:text-rose-400 uppercase font-black">
                                        {{ props.mistakeAnalytics.most_expensive.tag }} ({{ props.mistakeAnalytics.most_expensive.pnl }})
                                    </span>
                                </span>
                                <span v-if="props.mistakeAnalytics?.by_symbol?.[0]?.symbol">
                                    <span class="text-slate-400">Hotspot:</span> 
                                    <span class="ml-1 text-slate-950 dark:text-white uppercase font-black">{{ props.mistakeAnalytics.by_symbol[0].symbol }}</span>
                                </span>
                                <span v-if="props.mistakeAnalytics?.by_session?.[0]?.session">
                                    <span class="text-slate-400">Session:</span> 
                                    <span class="ml-1 text-slate-950 dark:text-white uppercase font-black">{{ props.mistakeAnalytics.by_session[0].session }}</span>
                                </span>
                            </template>
                            <span v-else class="text-slate-400">No mistake data yet</span>
                        </div>
                    </Deferred>
                </div>
            </template>
        </JournalTopBar>
        </template>

        <!-- Main Content Area with 60/40 Split -->
        <div class="mt-6">
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-10">
                <!-- Left Column (60% width) -->
                <div class="space-y-6 lg:col-span-6">
                    <!-- Stats Cards Grid -->
                    <Deferred data="stats">
                        <template #fallback>
                            <div class="grid animate-pulse grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                                <div v-for="i in 5" :key="i" class="h-28 rounded-3xl border border-slate-200 bg-white/60 dark:border-slate-800 dark:bg-slate-900/60" />
                            </div>
                        </template>

                        <JournalStatsCards :stats="props.stats" />
                    </Deferred>

                    <!-- Journal Log Feed -->
                    <Deferred data="entries">
                        <template #fallback>
                            <div class="space-y-3">
                                <div v-for="i in 4" :key="i" class="h-36 animate-pulse rounded-3xl border border-slate-200 bg-white/70 dark:border-slate-800 dark:bg-slate-900/70" />
                            </div>
                        </template>

                        <div v-if="entryList.length > 0" class="space-y-3">
                            <JournalEntryCard
                                v-for="entry in entryList"
                                :key="entry.id"
                                :entry="entry"
                            />

                            <Pagination
                                :meta="props.entries.meta"
                                :queryParams="entriesQueryParams"
                                class="px-1"
                            />
                        </div>

                        <div
                            v-else
                            class="rounded-[2rem] border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm dark:border-slate-700 dark:bg-slate-900"
                        >
                            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                <BookOpenText class="h-6 w-6" />
                            </div>

                            <h3 class="mt-5 text-lg font-black text-slate-950 dark:text-white">
                                No journal entries found
                            </h3>

                            <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500 dark:text-slate-400">
                                Review a closed trade first if you want a useful trading lesson. Write a daily review when you want to capture process quality.
                            </p>

                            <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
                                <Link
                                    :href="route('journal.create', { type: 'free_note' })"
                                    class="inline-flex h-11 items-center justify-center rounded-2xl bg-indigo-600 px-5 text-xs font-black uppercase tracking-widest text-white transition hover:bg-indigo-700 shadow-sm"
                                >
                                    Write free note
                                </Link>

                                <Link
                                    :href="route('journal.create', { type: 'daily_note' })"
                                    class="inline-flex h-11 items-center justify-center rounded-2xl border border-slate-200 px-5 text-xs font-black uppercase tracking-widest text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                >
                                    Write daily review
                                </Link>
                            </div>
                        </div>
                    </Deferred>
                </div>

                <!-- Right Column (40% width) -->
                <div class="space-y-4 lg:col-span-4">
                    <UnreviewedTradesSidebar
                        :unreviewedTrades="props.unreviewedTrades"
                        :filters="props.filters"
                    />

                    <JournalSidebarWidgets />
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
