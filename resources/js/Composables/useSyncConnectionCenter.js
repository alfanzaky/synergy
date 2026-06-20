import { computed, onMounted, onUnmounted, ref } from 'vue';
import axios from 'axios';
import { useFormatter } from '@/Composables/useFormatter';
import {
    ClipboardCheck,
    FileClock,
    RadioTower,
} from 'lucide-vue-next';

export function useSyncConnectionCenter(props) {
    const { formatDateTime } = useFormatter();

    const activeMode = ref('bootstrap');
    const revealedToken = ref(null);
    const isRevealingToken = ref(false);
    const revealTokenError = ref(null);
    const copyFeedback = ref({});
    const liveStats = ref(props.stats || {});
    const isPolling = ref(false);
    const pollAttempts = ref(0);
    const isForceResyncing = ref(false);
    const forceResyncMessage = ref(null);
    let pollInterval = null;

    const verification = computed(() => liveStats.value?.verification || {
        payload_received: false,
        account_matched: false,
        account_status: 'unknown',
        queue_processed: false,
        trades_imported_or_synced: false,
        last_sync_updated: false,
        connected_without_trades: false,
    });

    const selectedEndpoint = computed(() => props.liveSyncUrl);
    const selectedTokenLabel = computed(() => 'EA input token');
    const mt5DownloadInfo = computed(() => props.mt5Downloads || {});
    const packageUrl = computed(() => mt5DownloadInfo.value.package_url || '/downloads/mt5/ultrasync-v2.zip');
    const packageName = computed(() => mt5DownloadInfo.value.package_name || 'ultrasync-v2.zip');
    const wineInstallerName = computed(() => mt5DownloadInfo.value.wine_installer_name || 'install-ultrasync-wine.sh');
    const hasPortfolio = computed(() => Boolean(props.portfolio));
    const lastPayloadStatus = computed(() => {
        if (!verification.value.payload_received) return 'No payload received yet';
        if (verification.value.queue_processed) return 'Payload received and processed';

        return 'Payload received, waiting for queue';
    });
    const connectionHeadline = computed(() => {
        if (!verification.value.payload_received) return 'Waiting for MT5 payload';
        if (verification.value.account_status === 'mismatched') return 'Payload received, account mismatch';
        if (verification.value.connected_without_trades) return 'Connected, but no trades imported yet';
        if (verification.value.trades_imported_or_synced) return 'Connected and syncing trades';

        return 'Payload received, processing sync';
    });
    const showNoPayloadHelp = computed(() => hasPortfolio.value && isPolling.value && pollAttempts.value >= 2 && !verification.value.payload_received);

    const brokerTimeObservation = computed(() => liveStats.value?.broker_time_observation || {
        available: false,
        status: 'unknown',
        message: 'No broker server time observation has been received from MT5 yet.',
    });

    const brokerTimeStatusClass = (status) => ({
        matched: 'border-emerald-100 bg-emerald-50 text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300',
        mismatched: 'border-rose-100 bg-rose-50 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300',
        unknown: 'border-amber-100 bg-amber-50 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300',
    }[status] || 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300');

    const modeCards = [
        {
            id: 'bootstrap',
            title: 'Account Bootstrap Sync',
            endpointLabel: 'EA endpoint',
            description: 'Import identity, account snapshot, open state, full deals, cash movements, and reconstructed trades once.',
            icon: FileClock,
        },
        {
            id: 'live',
            title: 'Live Incremental Sync',
            endpointLabel: 'EA endpoint',
            description: 'After bootstrap, sync live account state and only new deals.',
            icon: RadioTower,
        },
        {
            id: 'symbol_specs',
            title: 'Symbol Specs Sync',
            endpointLabel: 'On-demand EA endpoint',
            description: 'Send broker contract specs only for symbols Ultrader requests.',
            icon: ClipboardCheck,
        },
    ];

    const bootstrapSteps = computed(() => [
        ['Download UltraSync package', `Download ${packageName.value}. It contains webhookdata_v2_optimized.mq5 and all required .mqh include files.`],
        ['Install to MT5', 'Open File > Open Data Folder. Put webhookdata_v2_optimized.mq5 in MQL5 > Experts, and put the .mqh files in MQL5 > Include > ultrade.'],
        ['Compile in MetaEditor', 'Open the EA in MetaEditor and compile until there are no errors.'],
        ['Enable Algo Trading', 'Turn on Algo Trading in the MT5 toolbar.'],
        ['Enable WebRequest', `Go to Tools > Options > Expert Advisors, enable Allow WebRequest, then add ${props.appBaseUrl || 'your app base URL'}.`],
        ['Copy URL and token', 'Copy the EA endpoint and revealed token into the EA Inputs.'],
        ['Drag EA onto chart', 'Attach the EA to any active chart and keep MT5 running.'],
        ['Wait for bootstrap', 'Ultrader will ACK every batch and switch the portfolio to active when the last batch is processed.'],
    ]);

    const liveSteps = computed(() => [
        ['Keep the EA running', 'After bootstrap is complete, the same EA automatically switches to live incremental sync.'],
        ['Send lightweight updates', 'Timer and trade events send account state, open positions, active pending orders, and only new deals.'],
        ['Watch the cursor', 'The last accepted deal ticket should advance as new broker deals arrive.'],
        ['Verify status', 'Wait for Payload received, Queue processed, and Last sync updated to turn green.'],
    ]);

    const symbolSpecsSteps = computed(() => [
        ['Let Ultrader detect missing specs', 'When a trade symbol has no contract specs, the webhook response requests only those symbols.'],
        ['EA sends requested specs', 'The EA reads contract size, tick size/value, volume limits, currencies, and calc mode from MT5.'],
        ['Keep suffixes distinct', 'Broker symbols such as XAUUSD, XAUUSD.m, and XAUUSD.pro are stored separately.'],
        ['Verify separately', 'Symbol specs status is shown independently from bootstrap and live sync.'],
    ]);

    const activeSteps = computed(() => {
        if (activeMode.value === 'live') return liveSteps.value;
        if (activeMode.value === 'symbol_specs') return symbolSpecsSteps.value;

        return bootstrapSteps.value;
    });

    const setupLabel = computed(() => ({
        bootstrap: 'Account Bootstrap Sync setup',
        live: 'Live Incremental Sync setup',
        symbol_specs: 'Symbol Specs Sync setup',
    }[activeMode.value] || 'UltraSync setup'));

    const checklistItems = computed(() => [
        {
            label: 'Payload received',
            ok: verification.value.payload_received,
            detail: liveStats.value?.last_payload_received_at ? formatDateTime(liveStats.value.last_payload_received_at) : 'Waiting for MT5 to call Ultrader',
        },
        {
            label: 'Account matched',
            ok: verification.value.account_matched,
            warn: verification.value.account_status === 'unknown',
            detail: verification.value.account_status === 'unknown' ? 'No account number in the latest payload yet' : verification.value.account_status,
        },
        {
            label: 'Queue processed',
            ok: verification.value.queue_processed,
            detail: liveStats.value?.last_sync_processed_at ? formatDateTime(liveStats.value.last_sync_processed_at) : 'Waiting for worker processing',
        },
        {
            label: 'Trades imported/synced',
            ok: verification.value.trades_imported_or_synced,
            warn: verification.value.connected_without_trades,
            detail: verification.value.connected_without_trades ? 'Connected, but no trades imported yet' : `${liveStats.value?.total_trades || 0} trade records`,
        },
        {
            label: 'Last sync updated',
            ok: verification.value.last_sync_updated,
            detail: liveStats.value?.last_sync_at ? formatDateTime(liveStats.value.last_sync_at) : 'No sync timestamp yet',
        },
    ]);

    const statusClass = (status) => ({
        connected: 'bg-emerald-50 text-emerald-700 border-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/20',
        active: 'bg-emerald-50 text-emerald-700 border-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/20',
        completed: 'bg-emerald-50 text-emerald-700 border-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/20',
        bootstrap_running: 'bg-indigo-50 text-indigo-700 border-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-300 dark:border-indigo-500/20',
        running: 'bg-indigo-50 text-indigo-700 border-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-300 dark:border-indigo-500/20',
        pending_bootstrap: 'bg-amber-50 text-amber-700 border-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/20',
        pending: 'bg-amber-50 text-amber-700 border-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/20',
        stale: 'bg-amber-50 text-amber-700 border-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/20',
        failed: 'bg-rose-50 text-rose-700 border-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:border-rose-500/20',
        error: 'bg-rose-50 text-rose-700 border-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:border-rose-500/20',
        disconnected: 'bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
    }[status] || 'bg-amber-50 text-amber-700 border-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:border-amber-500/20');

    const bootstrapSession = computed(() => liveStats.value?.sync_sessions?.bootstrap || null);
    const symbolSpecsSession = computed(() => liveStats.value?.sync_sessions?.symbol_specs || null);
    const bootstrapProgress = computed(() => {
        const session = bootstrapSession.value;

        if (!session?.last_batch_number) return 'Waiting for first batch';
        if (!session.total_batches) return `Batch ${session.last_batch_number} received`;

        return `${session.last_batch_number}/${session.total_batches} batches`;
    });
    const symbolSpecsRequired = computed(() => liveStats.value?.symbol_specs_required || []);

    const revealToken = async () => {
        if (isRevealingToken.value || !props.revealTokenUrl) return;

        isRevealingToken.value = true;
        revealTokenError.value = null;

        try {
            const response = await axios.post(props.revealTokenUrl);
            revealedToken.value = response.data.webhook_token ?? null;
        } catch (err) {
            const status = err.response?.status;
            revealTokenError.value = status === 429
                ? 'Too many reveal requests. Try again in a moment.'
                : status === 403
                    ? 'Access denied.'
                    : 'Failed to reveal token. Try again.';
        } finally {
            isRevealingToken.value = false;
        }
    };

    const copyToClipboard = async (text, type) => {
        if (!text) return;

        await navigator.clipboard.writeText(text);
        copyFeedback.value[type] = true;
        setTimeout(() => {
            copyFeedback.value[type] = false;
        }, 1800);
    };

    const fetchStatus = async () => {
        if (!hasPortfolio.value) return;

        try {
            const response = await axios.get(route('sync.status', props.portfolio.id));
            liveStats.value = response.data;
            pollAttempts.value += 1;
        } catch (error) {
            console.error('Failed to fetch sync status:', error);
        }
    };

    const forceResync = async () => {
        if (!props.forceResyncUrl || isForceResyncing.value) return;

        isForceResyncing.value = true;
        forceResyncMessage.value = null;

        try {
            const response = await axios.post(props.forceResyncUrl);
            forceResyncMessage.value = response.data.message || 'Force resync requested.';
            await fetchStatus();
        } catch (error) {
            forceResyncMessage.value = error.response?.data?.message || 'Failed to request force resync.';
        } finally {
            isForceResyncing.value = false;
        }
    };

    const startPolling = () => {
        if (isPolling.value || !hasPortfolio.value) return;

        isPolling.value = true;
        fetchStatus();
        pollInterval = setInterval(fetchStatus, 5000);
    };

    const stopPolling = () => {
        if (pollInterval) {
            clearInterval(pollInterval);
            pollInterval = null;
        }

        isPolling.value = false;
    };

    onMounted(() => {
        if (hasPortfolio.value) startPolling();
    });

    onUnmounted(stopPolling);

    return {
        activeMode,
        revealedToken,
        isRevealingToken,
        revealTokenError,
        copyFeedback,
        liveStats,
        isPolling,
        pollAttempts,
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
        bootstrapSession,
        symbolSpecsSession,
        bootstrapProgress,
        symbolSpecsRequired,
        revealToken,
        copyToClipboard,
        fetchStatus,
        forceResync,
        startPolling,
        stopPolling,
        formatDateTime,
    };
}
