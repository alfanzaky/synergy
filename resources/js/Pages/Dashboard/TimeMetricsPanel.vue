<script setup>
import { computed } from 'vue';
import { Deferred } from '@inertiajs/vue3';
import TimeMetrics from '@/Components/Domain/Dashboard/TimeMetrics.vue';
import TimeMetricsDigest from '@/Components/Domain/Dashboard/TimeMetricsDigest.vue';
import EmptyState from '@/Components/Common/EmptyState.vue';
import DeferredFallback from '@/Components/Shared/DeferredFallback.vue';

const props = defineProps({
    timeMetrics: {
        type: Object,
        default: () => ({}),
    },
    intradayPnl: {
        type: Object,
        default: () => ({ labels: [], data: [] }),
    },
});

const intraday = computed(() => props.intradayPnl || { labels: [], data: [] });

const hasTimeMetricsData = computed(() => {
    const metrics = props.timeMetrics || {};

    return [
        metrics?.winRateByDuration,
        metrics?.avgHoldTimeByResult,
        metrics?.avgHoldTimeBySide,
        metrics?.dayOfWeek?.labels,
        metrics?.hourOfDay?.labels,
        intraday.value?.labels,
    ].some((dataset) => Array.isArray(dataset) && dataset.length > 0);
});
</script>

<template>
    <div class="mt-8">
        <Deferred :data="['timeMetrics', 'intradayPnl']">
            <template #fallback>
                <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                    <div class="rounded-3xl border border-gray-200/60 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 lg:p-8">
                        <div class="mb-6 h-4 w-40 rounded-full bg-gray-100 dark:bg-slate-800"></div>
                        <DeferredFallback type="list" :count="4" />
                    </div>

                    <div class="rounded-3xl border border-gray-200/60 bg-white p-6 dark:border-slate-800 dark:bg-slate-900 lg:p-8">
                        <div class="mb-6 h-4 w-48 rounded-full bg-gray-100 dark:bg-slate-800"></div>
                        <div class="relative min-h-[260px]">
                            <DeferredFallback type="chart" label="Mapping session patterns..." />
                        </div>
                    </div>
                </div>
            </template>

            <div v-if="hasTimeMetricsData" class="space-y-6">
                <TimeMetricsDigest :data="timeMetrics" />
                <TimeMetrics :data="timeMetrics" :intraday="intraday" />
            </div>

            <div v-else class="rounded-[40px] border border-gray-200/60 bg-white px-6 py-8 dark:border-slate-800 dark:bg-slate-900 lg:px-10 lg:py-12">
                <EmptyState
                    title="No time patterns yet"
                    message="Session timing, holding-time clusters, and weekday edges appear after you build enough closed trade history to compare."
                    :show-action="false"
                />
            </div>
        </Deferred>
    </div>
</template>
