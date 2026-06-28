<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import DashboardTopBar from '@/Components/Domain/Dashboard/DashboardTopBar.vue';
import OverviewPanel from './OverviewPanel.vue';
import AnalyticsPanel from './AnalyticsPanel.vue';
import TimeMetricsPanel from './TimeMetricsPanel.vue';
import CalendarPanel from './CalendarPanel.vue';
import EmptyState from '@/Components/Common/EmptyState.vue';
import BrokerTimezoneWelcomeModal from '@/Components/Domain/Onboarding/BrokerTimezoneWelcomeModal.vue';

const props = defineProps({
    activePortfolio: {
        type: Object,
        default: () => ({}),
    },
    summary: {
        type: Object,
        default: () => ({}),
    },
    filters: {
        type: Object,
        default: () => ({ range: '7d' }),
    },
    dailyPnl: {
        type: Object,
        default: () => ({ labels: [], data: [], range: '7d' }),
    },
    analytics: {
        type: Object,
        default: () => ({}),
    },
    timeMetrics: {
        type: Object,
        default: () => ({}),
    },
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
    displayTimezone: {
        type: String,
        default: 'Asia/Jakarta',
    },
    calendarDateBasis: {
        type: String,
        default: 'opened_at',
    },
    intradayPnl: {
        type: Object,
        default: () => ({ labels: [], data: [] }),
    },
    journalWorkflow: {
        type: Object,
        default: () => ({
            pending_review_count: 0,
            latest_pending_trade: null,
            needs_daily_review: false,
        }),
    },
    mt5Health: {
        type: Object,
        default: () => ({
            status: 'never_connected',
            label: 'Not Connected',
            lastSyncAt: null,
            lastError: null,
            syncStatus: null,
            hasSyncedBefore: false,
            showBadge: false,
        }),
    },
    onboarding: {
        type: Object,
        default: () => ({
            show_broker_timezone_welcome: false,
            portfolio_id: null,
            portfolio_name: null,
            broker_timezone: 0,
        }),
    },
});

const activeTab = ref('overview');
const activeRange = ref(props.filters?.range || props.dailyPnl?.range || '7d');
const showBrokerTimezoneWelcome = ref(props.onboarding?.show_broker_timezone_welcome ?? false);

// Unwrap Laravel API Resource 'data' envelope
const summaryData = computed(() => props.summary?.data || props.summary || {});
const analyticsData = computed(() => props.analytics?.data || props.analytics || {});
const intradayPnl = computed(() => props.intradayPnl || { labels: [], data: [] });

// Currency code from summary
const currency = computed(() => summaryData.value?.currency || 'USD');

const connectionType = computed(() => (
    summaryData.value?.connection_type
    || props.activePortfolio?.connection_type
    || props.activePortfolio?.data?.connection_type
    || null
));

const activePortfolioId = computed(() => (
    props.activePortfolio?.id
    || props.activePortfolio?.data?.id
    || null
));

watch(() => props.filters?.range, (range) => {
    activeRange.value = range || props.dailyPnl?.range || '7d';
});

const cleanParams = (params) => Object.entries(params).reduce((acc, [key, value]) => {
    if (value !== null && value !== undefined && value !== '') {
        acc[key] = value;
    }

    return acc;
}, {});

const handleDashboardFilters = ({ range }) => {
    activeRange.value = range || '7d';

    router.get(route('dashboard'), cleanParams({
        range: activeRange.value,
        portfolio_id: activePortfolioId.value,
    }), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: [
            'filters',
            'summary',
            'dailyPnl',
            'analytics',
            'intradayPnl',
            'timeMetrics',
            'calendarEvents',
            'weeklyStats',
            'monthlyStats',
            'journalWorkflow',
            'mt5Health',
        ],
    });
};

const closeBrokerTimezoneWelcome = () => {
    showBrokerTimezoneWelcome.value = false;
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Dashboard" />
        <!-- Tabs Navigation -->
        <template #header>
            <DashboardTopBar
            v-model="activeTab"
            :range="activeRange"
            :connection-type="connectionType"
            :mt5-health="mt5Health"
            @apply:filters="handleDashboardFilters"
        />
        </template>
        <!-- Overview Tab -->
        <OverviewPanel
            v-if="activeTab === 'overview'"
            :active-portfolio="activePortfolio"
            :summary-data="summaryData"
            :analytics-data="analyticsData"
            :currency="currency"
            :journal-workflow="journalWorkflow"
            :daily-pnl="dailyPnl"
        />
        <!-- /overview panel -->

        <!-- Analytics Tab -->
        <AnalyticsPanel
            v-else-if="activeTab === 'analytics'"
            :analytics-data="analyticsData"
            :currency="currency"
        />

        <!-- Time Metrics Tab -->
        <TimeMetricsPanel
            v-else-if="activeTab === 'time-metrics'"
            :time-metrics="timeMetrics"
            :intraday-pnl="intradayPnl"
        />

        <!-- Calendar Tab -->
        <CalendarPanel
            v-else-if="activeTab === 'calendar'"
            :calendar-events="calendarEvents"
            :weekly-stats="weeklyStats"
            :monthly-stats="monthlyStats"
            :currency="currency"
            :display-timezone="displayTimezone"
            :calendar-date-basis="calendarDateBasis"
            :active-portfolio-id="activePortfolioId"
            :active-range="activeRange"
        />

        <!-- Placeholder Tabs -->
        <div v-else class="mt-8 rounded-[40px] border border-gray-200/60 bg-white px-6 py-8 dark:border-slate-800 dark:bg-slate-900 lg:px-10 lg:py-12">
            <EmptyState
                title="This dashboard view is still being prepared"
                message="Switch back to Overview, Analytics, Time Metrics, or Calendar to keep exploring your current trading data."
            />
        </div>

        <BrokerTimezoneWelcomeModal
            v-if="showBrokerTimezoneWelcome"
            :portfolio="activePortfolio"
            @close="closeBrokerTimezoneWelcome"
        />
    </AuthenticatedLayout>
</template>
