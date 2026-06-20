<script setup>
import DashboardKpiGrid from '@/Components/Domain/Dashboard/DashboardKpiGrid.vue';
import DashboardJournalWorkflow from '@/Components/Domain/Dashboard/DashboardJournalWorkflow.vue';
import DailyPnlChart from '@/Components/Domain/Dashboard/DailyPnlChart.vue';

defineProps({
    activePortfolio: {
        type: Object,
        default: () => ({}),
    },
    summaryData: {
        type: Object,
        default: () => ({}),
    },
    analyticsData: {
        type: Object,
        default: () => ({}),
    },
    currency: {
        type: String,
        default: 'USD',
    },
    journalWorkflow: {
        type: Object,
        default: () => ({
            pending_review_count: 0,
            latest_pending_trade: null,
            needs_daily_review: false,
        }),
    },
    dailyPnl: {
        type: Object,
        default: () => ({
            labels: [],
            data: [],
            range: '7d',
        }),
    },
});
</script>

<template>
    <div id="panel-overview" role="tabpanel" aria-labelledby="tab-overview">
        <div class="mt-6 space-y-4">
            <DashboardKpiGrid
                :active-portfolio="activePortfolio"
                :summary-data="summaryData"
                :analytics-data="analyticsData"
                :currency="currency"
            />

            <DashboardJournalWorkflow
                :journal-workflow="journalWorkflow"
            />

            <DailyPnlChart
                :daily-pnl="dailyPnl"
            />
        </div>
    </div>
</template>