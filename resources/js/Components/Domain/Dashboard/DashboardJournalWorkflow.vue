<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    BookOpenCheck,
    Landmark,
    RadioTower,
} from 'lucide-vue-next';

const props = defineProps({
    journalWorkflow: {
        type: Object,
        default: () => ({
            pending_review_count: 0,
            needs_daily_review: false,
            latest_pending_trade: null,
        }),
    },
});

const workflow = computed(() => props.journalWorkflow || {});

const latestPendingTrade = computed(() => {
    const trade = workflow.value?.latest_pending_trade;

    return trade?.data || trade || null;
});

const pendingReviewCount = computed(() => Number(workflow.value?.pending_review_count || 0));

const dailyReviewText = computed(() => (
    workflow.value?.needs_daily_review
        ? 'Today still needs a review.'
        : 'Daily review completed.'
));
</script>

<template>
    <div class="grid grid-cols-1 gap-3 lg:grid-cols-3">
        <div class="rounded-2xl border border-amber-100 bg-amber-50/70 p-5 dark:border-amber-500/20 dark:bg-amber-500/10">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-amber-700 dark:text-amber-300">
                        Pending Reviews
                    </p>

                    <p class="mt-2 text-2xl font-black text-slate-900 dark:text-white">
                        {{ pendingReviewCount }}
                    </p>

                    <p class="mt-1 text-xs font-medium text-amber-800/80 dark:text-amber-200/80">
                        Closed trades waiting for review.
                    </p>
                </div>

                <BookOpenCheck class="h-5 w-5 text-amber-500" />
            </div>

            <Link
                v-if="latestPendingTrade?.id"
                :href="route('journal.create', { trade_id: latestPendingTrade.id })"
                class="mt-4 inline-flex h-10 items-center justify-center rounded-xl bg-amber-600 px-4 text-[10px] font-black uppercase tracking-widest text-white transition hover:bg-amber-500 active:scale-[0.98]"
            >
                Review {{ latestPendingTrade.symbol }}
            </Link>
        </div>

        <div class="rounded-2xl border border-indigo-100 bg-indigo-50/60 p-5 dark:border-indigo-500/20 dark:bg-indigo-500/10">
            <p class="text-[10px] font-black uppercase tracking-widest text-indigo-700 dark:text-indigo-300">
                Daily Review
            </p>

            <p class="mt-2 text-sm font-bold text-slate-900 dark:text-white">
                {{ dailyReviewText }}
            </p>

            <Link
                :href="route('journal.create', { type: 'daily_note' })"
                class="mt-4 inline-flex h-10 items-center justify-center rounded-xl bg-indigo-600 px-4 text-[10px] font-black uppercase tracking-widest text-white transition hover:bg-indigo-500 active:scale-[0.98]"
            >
                Write Daily Review
            </Link>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <Link
                :href="route('balance-ledger.index')"
                class="rounded-2xl border border-gray-200 bg-white p-5 transition hover:border-emerald-200 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-500/30"
            >
                <Landmark class="h-5 w-5 text-emerald-500" />

                <p class="mt-3 text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400">
                    Ledger
                </p>
            </Link>

            <Link
                :href="route('sync.diagnostics')"
                class="rounded-2xl border border-gray-200 bg-white p-5 transition hover:border-indigo-200 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500/30"
            >
                <RadioTower class="h-5 w-5 text-indigo-500" />

                <p class="mt-3 text-xs font-black uppercase tracking-widest text-slate-500 dark:text-slate-400">
                    MT5 Health
                </p>
            </Link>
        </div>
    </div>
</template>