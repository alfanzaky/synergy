<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import BrokerTimeObservation from '@/Components/Domain/Sync/BrokerTimeObservation.vue';
import ConnectionSummary from '@/Components/Domain/Sync/ConnectionSummary.vue';
import EmptyPortfolioState from '@/Components/Domain/Sync/EmptyPortfolioState.vue';
import SyncConnectionSidebar from '@/Components/Domain/Sync/SyncConnectionSidebar.vue';
import SyncModeSelector from '@/Components/Domain/Sync/SyncModeSelector.vue';
import SyncPageHeader from '@/Components/Domain/Sync/SyncPageHeader.vue';
import SyncSetupGuide from '@/Components/Domain/Sync/SyncSetupGuide.vue';
import SyncStatusCards from '@/Components/Domain/Sync/SyncStatusCards.vue';
import { useSyncConnectionCenter } from '@/Composables/useSyncConnectionCenter';

const props = defineProps({
    portfolio: Object,
    stats: { type: Object, default: () => ({}) },
    liveSyncUrl: String,
    importUrl: String,
    appBaseUrl: String,
    diagnosticsUrl: String,
    hasSyncedBefore: Boolean,
    revealTokenUrl: String,
    forceResyncUrl: String,
    mt5Downloads: {
        type: Object,
        default: () => ({}),
    },
});

const {
    activeMode,
    revealedToken,
    isRevealingToken,
    revealTokenError,
    copyFeedback,
    liveStats,
    isPolling,
    isForceResyncing,
    forceResyncMessage,
    verification,
    selectedEndpoint,
    selectedTokenLabel,
    mt5DownloadInfo,
    packageUrl,
    packageName,
    wineInstallerName,
    hasPortfolio,
    lastPayloadStatus,
    connectionHeadline,
    showNoPayloadHelp,
    brokerTimeObservation,
    brokerTimeStatusClass,
    modeCards,
    activeSteps,
    setupLabel,
    checklistItems,
    statusClass,
    symbolSpecsSession,
    bootstrapProgress,
    symbolSpecsRequired,
    revealToken,
    copyToClipboard,
    fetchStatus,
    forceResync,
    startPolling,
    formatDateTime,
} = useSyncConnectionCenter(props);
</script>

<template>
    <Head title="MT5 Connection Center" />

    <AuthenticatedLayout>
        <div class="mx-auto w-full max-w-screen-2xl space-y-6">
            <SyncPageHeader
                :has-portfolio="hasPortfolio"
                :diagnostics-url="diagnosticsUrl"
            />

            <EmptyPortfolioState v-if="!hasPortfolio" />

            <template v-else>
                <ConnectionSummary
                    :portfolio="portfolio"
                    :live-stats="liveStats"
                    :diagnostics-url="diagnosticsUrl"
                    :last-payload-status="lastPayloadStatus"
                    :connection-headline="connectionHeadline"
                    :status-class="statusClass"
                    :format-date-time="formatDateTime"
                />

                <BrokerTimeObservation
                    :broker-time-observation="brokerTimeObservation"
                    :portfolio="portfolio"
                    :broker-time-status-class="brokerTimeStatusClass"
                    :format-date-time="formatDateTime"
                />

                <SyncStatusCards
                    :portfolio="portfolio"
                    :live-stats="liveStats"
                    :bootstrap-progress="bootstrapProgress"
                    :symbol-specs-session="symbolSpecsSession"
                    :symbol-specs-required="symbolSpecsRequired"
                    :is-force-resyncing="isForceResyncing"
                    :force-resync-url="forceResyncUrl"
                    :force-resync-message="forceResyncMessage"
                    :status-class="statusClass"
                    :format-date-time="formatDateTime"
                    @force-resync="forceResync"
                />

                <SyncModeSelector
                    v-model:active-mode="activeMode"
                    :mode-cards="modeCards"
                    :live-sync-url="liveSyncUrl"
                />

                <section class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_390px]">
                    <SyncSetupGuide
                        :setup-label="setupLabel"
                        :package-url="packageUrl"
                        :package-name="packageName"
                        :mt5-download-info="mt5DownloadInfo"
                        :wine-installer-name="wineInstallerName"
                        :active-steps="activeSteps"
                        :is-polling="isPolling"
                        @verify="startPolling"
                    />

                    <SyncConnectionSidebar
                        :selected-endpoint="selectedEndpoint"
                        :selected-token-label="selectedTokenLabel"
                        :revealed-token="revealedToken"
                        :reveal-token-error="revealTokenError"
                        :is-revealing-token="isRevealingToken"
                        :reveal-token-url="revealTokenUrl"
                        :copy-feedback="copyFeedback"
                        :checklist-items="checklistItems"
                        :connection-headline="connectionHeadline"
                        :show-no-payload-help="showNoPayloadHelp"
                        :verification="verification"
                        :diagnostics-url="diagnosticsUrl"
                        :portfolio="portfolio"
                        :app-base-url="appBaseUrl"
                        @copy="copyToClipboard"
                        @fetch-status="fetchStatus"
                        @hide-token="revealedToken = null"
                        @reveal-token="revealToken"
                    />
                </section>
            </template>
        </div>
    </AuthenticatedLayout>
</template>
