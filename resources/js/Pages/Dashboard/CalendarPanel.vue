<script setup>
import { computed } from 'vue';
import { Deferred, Link } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3';
import TradingCalendar from '@/Components/Domain/Dashboard/TradingCalendar.vue';
import EmptyState from '@/Components/Common/EmptyState.vue';
import DeferredFallback from '@/Components/Shared/DeferredFallback.vue';

const props = defineProps({
    calendarEvents: {
        type: Array,
        default: () => [],
    },
    weeklyStats: {
        type: Array,
        default: () => [],
    },
    monthlyStats: {
        type: Array,
        default: () => [],
    },
    currency: {
        type: String,
        default: 'USD',
    },
    displayTimezone: {
        type: String,
        default: 'Asia/Jakarta',
    },
    calendarDateBasis: {
        type: String,
        default: 'opened_at',
    },
    // Passed down from Dashboard.vue so we can preserve them on reload
    activePortfolioId: {
        type: [Number, String, null],
        default: null,
    },
    activeRange: {
        type: String,
        default: '7d',
    },
});

const hasCalendarData = computed(() => (
    [
        props.calendarEvents,
        props.weeklyStats,
        props.monthlyStats,
    ].some((dataset) => Array.isArray(dataset) && dataset.length > 0)
));

/**
 * Real date-basis toggle handler.
 * Fires a partial Inertia reload so only calendar-related props are re-fetched
 * from the server with the new `calendar_date_basis` query parameter.
 */
const updateCalendarDateBasis = (basis) => {
    const params = {};

    if (props.activeRange) {
        params.range = props.activeRange;
    }

    if (props.activePortfolioId) {
        params.portfolio_id = props.activePortfolioId;
    }

    params.calendar_date_basis = basis;

    router.get(route('dashboard'), params, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        only: ['calendarEvents', 'weeklyStats', 'monthlyStats', 'calendarDateBasis'],
    });
};
</script>

<template>
    <div class="mt-8">
        <Deferred :data="['calendarEvents', 'weeklyStats', 'monthlyStats']">
            <template #fallback>
                <div class="rounded-[40px] border border-gray-200/60 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 lg:p-8">
                    <div class="flex flex-col gap-6">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="h-4 w-48 rounded-full bg-gray-100 dark:bg-slate-800"></div>
                            <div class="h-10 w-40 rounded-2xl bg-gray-100 dark:bg-slate-800"></div>
                        </div>

                        <div class="relative min-h-[420px]">
                            <DeferredFallback type="chart" label="Loading trading calendar..." />
                        </div>
                    </div>
                </div>
            </template>

            <TradingCalendar
                v-if="hasCalendarData"
                :events="calendarEvents"
                :weekly-stats="weeklyStats"
                :monthly-stats="monthlyStats"
                :currency="currency"
                :display-timezone="displayTimezone"
                :date-basis="calendarDateBasis"
                @update:date-basis="updateCalendarDateBasis"
            />

            <div v-else class="rounded-[40px] border border-gray-200/60 bg-white px-6 py-8 dark:border-slate-800 dark:bg-slate-900 lg:px-10 lg:py-12">
                <EmptyState
                    title="Your trading calendar is still quiet"
                    message="Daily outcomes and weekly or monthly rollups will populate here once you begin recording completed trades."
                    :show-action="true"
                >
                    <template #action>
                        <Link
                            :href="route('trades.create')"
                            class="inline-flex h-12 items-center justify-center rounded-2xl bg-indigo-600 px-6 text-[11px] font-black uppercase tracking-[0.28em] text-white transition hover:bg-indigo-500 active:scale-[0.98]"
                        >
                            Record a Trade
                        </Link>
                    </template>
                </EmptyState>
            </div>
        </Deferred>
    </div>
</template>