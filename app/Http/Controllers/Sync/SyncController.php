<?php

namespace App\Http\Controllers\Sync;

use App\Http\Controllers\Controller;
use App\Models\Mt5RawEvent;
use App\Models\Mt5SyncSession;
use App\Models\Portfolio;
use App\Models\SymbolSpec;
use App\Models\Trade;
use App\Services\MetaTrader\BrokerTimeObservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class SyncController extends Controller
{
    /**
     * Display the sync wizard page.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $liveSyncUrl = config('app.url').'/webhook/mt5';
        $importUrl = config('app.url').'/webhook/mt5/import';
        $diagnosticsUrl = route('sync.diagnostics');
        $connectionModes = $this->connectionModeMetadata($liveSyncUrl, $importUrl);
        $portfolioId = $request->filled('portfolio_id') ? (int) $request->input('portfolio_id') : null;

        $portfolioQuery = $user->portfolios()
            ->select($this->portfolioSelectColumns());

        $portfolio = $portfolioId
            ? $portfolioQuery->findOrFail($portfolioId)
            : (clone $portfolioQuery)->where('is_default', true)->first() ?? (clone $portfolioQuery)->first();

        if (! $portfolio) {
            return Inertia::render('Sync/Index', [
                'portfolio' => null,
                'stats' => $this->getEmptyStats(),
                'liveSyncUrl' => $liveSyncUrl,
                'importUrl' => $importUrl,
                'appBaseUrl' => config('app.url'),
                'diagnosticsUrl' => $diagnosticsUrl,
                'connectionModes' => $connectionModes,
                'mt5Downloads' => $this->mt5DownloadMetadata(),
                'emptyState' => [
                    'title' => 'Create a portfolio before connecting MT5.',
                    'description' => 'A portfolio represents the trading account that receives MT5 data.',
                    'createPortfolioUrl' => route('portfolios.create'),
                ],
                'hasSyncedBefore' => false,
            ]);
        }

        $stats = $this->getPortfolioSyncStats($portfolio);
        $hasSyncedBefore = Trade::where('portfolio_id', $portfolio->id)
            ->whereNotNull('mt5_deal_ticket')
            ->exists();

        return Inertia::render('Sync/Index', [
            'portfolio' => $portfolio,
            'stats' => $stats,
            'liveSyncUrl' => $liveSyncUrl,
            'importUrl' => $importUrl,
            'appBaseUrl' => config('app.url'),
            'diagnosticsUrl' => route('sync.diagnostics', ['portfolio_id' => $portfolio->id]),
            'connectionModes' => $connectionModes,
            'mt5Downloads' => $this->mt5DownloadMetadata($portfolio->id),
            'hasSyncedBefore' => $hasSyncedBefore,
            'forceResyncUrl' => route('sync.force-resync', ['portfolio_id' => $portfolio->id]),
            // Token tidak disertakan di sini. Frontend wajib menggunakan
            // endpoint reveal yang ter-throttle dan tercatat di audit log.
            'revealTokenUrl' => route('portfolios.reveal-token', $portfolio->id),
        ]);
    }

    public function forceResync(Request $request): JsonResponse
    {
        $user = $request->user();
        $portfolio = $user->portfolios()->findOrFail((int) $request->input('portfolio_id'));

        if (Schema::hasColumn('portfolios', 'mt5_sync_status')) {
            $portfolio->update([
                'mt5_sync_status' => 'pending_bootstrap',
                'connection_status' => 'pending_bootstrap',
            ]);
        }

        if (Schema::hasTable('mt5_sync_sessions')) {
            Mt5SyncSession::create([
                'portfolio_id' => $portfolio->id,
                'account_login' => $portfolio->meta_api_account_id,
                'server' => $portfolio->broker_server,
                'mode' => 'bootstrap',
                'status' => 'pending',
                'metadata' => [
                    'force_resync_requested_at' => now()->toISOString(),
                    'reason' => 'user_requested',
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'mt5_sync_status' => 'pending_bootstrap',
            'message' => 'Force resync requested. Keep MT5 running so the EA can rerun account bootstrap.',
        ]);
    }

    public function readme(Request $request): Response
    {
        $user = $request->user();
        $portfolioId = $request->filled('portfolio_id') ? (int) $request->input('portfolio_id') : null;
        $portfolio = $portfolioId
            ? $user->portfolios()->select('id', 'name')->findOrFail($portfolioId)
            : (
                $user->portfolios()->select('id', 'name', 'is_default')->where('is_default', true)->first()
                ?? $user->portfolios()->select('id', 'name')->first()
            );

        $readmePath = public_path('downloads/mt5/ultrasync-v2/README.md');

        abort_unless(File::exists($readmePath), 404);

        return Inertia::render('Sync/Readme', [
            'portfolio' => $portfolio,
            'readme' => File::get($readmePath),
            'downloadUrl' => asset('downloads/mt5/ultrasync-v2.zip'),
            'rawReadmeUrl' => asset('downloads/mt5/ultrasync-v2/README.md'),
            'syncUrl' => route('sync.index', $portfolio ? ['portfolio_id' => $portfolio->id] : []),
        ]);
    }

    /**
     * Get live sync status for polling.
     */
    public function status(Request $request, ?Portfolio $portfolio = null): JsonResponse
    {
        $user = $request->user();

        // If no portfolio provided, use default
        if (! $portfolio) {
            $portfolio = Portfolio::where('user_id', $user->id)
                ->where('is_default', true)
                ->first();
        } else {
            // Ensure ownership
            if ($portfolio->user_id !== $user->id) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        if (! $portfolio) {
            return response()->json($this->getEmptyStats());
        }

        return response()->json($this->getPortfolioSyncStats($portfolio));
    }

    public function diagnostics(Request $request): Response
    {
        $user = $request->user();
        $portfolioId = $request->filled('portfolio_id') ? (int) $request->input('portfolio_id') : null;
        $portfolio = $portfolioId
            ? $user->portfolios()->findOrFail($portfolioId)
            : $user->portfolios()->where('is_default', true)->first() ?? $user->portfolios()->first();

        $diagnostics = null;

        if ($portfolio) {
            $latestEvent = Mt5RawEvent::query()
                ->where('portfolio_id', $portfolio->id)
                ->latest('created_at')
                ->first();

            $latestProcessedEvent = Mt5RawEvent::query()
                ->where('portfolio_id', $portfolio->id)
                ->whereNotNull('processed_at')
                ->latest('processed_at')
                ->first();

            $latestPayloadId = Cache::get("mt5_latest_ingested_payload_id_{$portfolio->id}");
            $latestPayload = $latestPayloadId
                ? Cache::get("mt5_payload_{$portfolio->id}_{$latestPayloadId}")
                : Cache::get("mt5_payload_{$portfolio->id}");

            $payloadAccount = data_get($latestEvent?->payload, 'account.login')
                ?? data_get($latestEvent?->payload, 'account.number')
                ?? data_get($latestEvent?->payload, 'login')
                ?? data_get($latestEvent?->payload, 'account_number');

            $expectedAccount = $portfolio->meta_api_account_id;

            $lastSyncError = Schema::hasColumn('portfolios', 'last_sync_error')
                ? $portfolio->last_sync_error
                : null;

            $brokerTimeObservation = app(BrokerTimeObservationService::class)->latestSummaryForPortfolio($portfolio);

            $diagnostics = [
                'connection_status' => $portfolio->connection_status,
                'last_payload_received_at' => $latestEvent?->created_at?->toISOString(),
                'last_payload_event_type' => $latestEvent?->event_type,
                'last_payload_sequence' => $latestEvent?->broker_sequence,
                'last_sync_processed_at' => $latestProcessedEvent?->processed_at?->toISOString() ?? $portfolio->last_sync_at?->toISOString(),
                'last_error' => $portfolio->connection_status === 'error' ? $lastSyncError : null,
                'queue' => $this->queueDiagnostics(),
                'account' => [
                    'expected' => $expectedAccount,
                    'received' => $payloadAccount,
                    'status' => ! $expectedAccount || ! $payloadAccount
                        ? 'unknown'
                        : ((string) $expectedAccount === (string) $payloadAccount ? 'matched' : 'mismatched'),
                ],
                'token' => [
                    'configured' => filled($portfolio->webhook_token),
                    'masked' => $portfolio->webhook_token ? substr($portfolio->webhook_token, 0, 4).'••••'.substr($portfolio->webhook_token, -4) : null,
                ],
                'webhook_url' => config('app.url').'/webhook/mt5',
                'latest_payload_cached' => $latestPayload !== null,
                'latest_payload_id' => $latestPayloadId,
                'broker_time_observation' => $brokerTimeObservation,
            ];
        }

        return Inertia::render('Sync/Diagnostics', [
            'portfolio' => $portfolio,
            'portfolios' => $user->portfolios()->select('id', 'name', 'connection_status')->orderBy('name')->get(),
            'diagnostics' => $diagnostics,
            'filters' => ['portfolio_id' => $portfolio?->id],
        ]);
    }

    /**
     * Helper to get stats for a portfolio.
     */
    private function getPortfolioSyncStats(Portfolio $portfolio): array
    {
        $latestEvent = Schema::hasTable('mt5_raw_events')
            ? Mt5RawEvent::query()->where('portfolio_id', $portfolio->id)->latest('created_at')->first()
            : null;
        $latestProcessedEvent = Schema::hasTable('mt5_raw_events')
            ? Mt5RawEvent::query()
                ->where('portfolio_id', $portfolio->id)
                ->whereNotNull('processed_at')
                ->latest('processed_at')
                ->first()
            : null;

        $stats = DB::table('trades')
            ->where('portfolio_id', $portfolio->id)
            ->select([
                DB::raw('count(*) as total_trades'),
                DB::raw('sum(case when status = "closed" then 1 else 0 end) as closed_trades'),
                DB::raw('sum(case when status = "open" then 1 else 0 end) as open_trades'),
                DB::raw('min(closed_at) as oldest_closed_at'),
                DB::raw('max(closed_at) as newest_closed_at'),
                DB::raw('sum(profit_loss) as total_pnl'),
            ])
            ->first();

        $totalTrades = (int) $stats->total_trades;
        $payloadAccount = data_get($latestEvent?->payload, 'account.login')
            ?? data_get($latestEvent?->payload, 'account.number')
            ?? data_get($latestEvent?->payload, 'login')
            ?? data_get($latestEvent?->payload, 'account_number');
        $expectedAccount = $portfolio->meta_api_account_id;
        $accountStatus = ! $expectedAccount || ! $payloadAccount
            ? 'unknown'
            : ((string) $expectedAccount === (string) $payloadAccount ? 'matched' : 'mismatched');
        $payloadReceived = $latestEvent !== null;
        $queueProcessed = $latestProcessedEvent !== null;
        $lastSyncUpdated = $portfolio->last_sync_at !== null;
        $brokerTimeObservation = app(BrokerTimeObservationService::class)
            ->latestSummaryForPortfolio($portfolio);

        return [
            'total_trades' => $totalTrades,
            'closed_trades' => (int) $stats->closed_trades,
            'open_trades' => (int) $stats->open_trades,
            'oldest_closed_at' => $stats->oldest_closed_at,
            'newest_closed_at' => $stats->newest_closed_at,
            'last_sync_at' => $portfolio->last_sync_at ? $portfolio->last_sync_at->toISOString() : null,
            'connection_status' => $portfolio->connection_status,
            'total_pnl' => round((float) $stats->total_pnl, 2),
            'currency' => $portfolio->currency,
            'last_payload_received_at' => $latestEvent?->created_at?->toISOString(),
            'last_payload_event_type' => $latestEvent?->event_type,
            'last_payload_sequence' => $latestEvent?->broker_sequence,
            'last_sync_processed_at' => $latestProcessedEvent?->processed_at?->toISOString(),
            'account_match_status' => $accountStatus,
            'mt5_sync_status' => Schema::hasColumn('portfolios', 'mt5_sync_status')
                ? ($portfolio->mt5_sync_status ?? 'pending_bootstrap')
                : $portfolio->connection_status,
            'symbol_specs_status' => Schema::hasColumn('portfolios', 'symbol_specs_status')
                ? ($portfolio->symbol_specs_status ?? 'pending')
                : 'unknown',
            'sync_sessions' => $this->syncSessionStats($portfolio),
            'symbol_specs_required' => $this->missingSpecsForExistingTrades($portfolio),
            'broker_time_observation' => $brokerTimeObservation,
            'verification' => [
                'payload_received' => $payloadReceived,
                'account_matched' => $accountStatus === 'matched',
                'account_status' => $accountStatus,
                'queue_processed' => $queueProcessed,
                'trades_imported_or_synced' => $totalTrades > 0,
                'last_sync_updated' => $lastSyncUpdated,
                'connected_without_trades' => $payloadReceived
                    && $queueProcessed
                    && $lastSyncUpdated
                    && $accountStatus !== 'mismatched'
                    && $totalTrades === 0,
            ],
        ];
    }

    /**
     * Helper for empty stats.
     */
    private function getEmptyStats(): array
    {
        return [
            'total_trades' => 0,
            'closed_trades' => 0,
            'open_trades' => 0,
            'oldest_closed_at' => null,
            'newest_closed_at' => null,
            'last_sync_at' => null,
            'connection_status' => 'disconnected',
            'total_pnl' => 0,
            'currency' => 'USD',
            'last_payload_received_at' => null,
            'last_payload_event_type' => null,
            'last_payload_sequence' => null,
            'last_sync_processed_at' => null,
            'account_match_status' => 'unknown',
            'mt5_sync_status' => 'disconnected',
            'symbol_specs_status' => 'unknown',
            'sync_sessions' => [
                'bootstrap' => null,
                'symbol_specs' => null,
            ],
            'symbol_specs_required' => [],
            'broker_time_observation' => [
                'available' => false,
                'status' => 'unknown',
                'message' => 'No broker server time observation has been received from MT5 yet.',
            ],
            'verification' => [
                'payload_received' => false,
                'account_matched' => false,
                'account_status' => 'unknown',
                'queue_processed' => false,
                'trades_imported_or_synced' => false,
                'last_sync_updated' => false,
                'connected_without_trades' => false,
            ],
        ];
    }

    private function queueDiagnostics(): array
    {
        if (! Schema::hasTable('jobs')) {
            return [
                'available' => false,
                'pending_jobs' => null,
                'failed_jobs' => null,
            ];
        }

        return [
            'available' => true,
            'pending_jobs' => DB::table('jobs')->count(),
            'failed_jobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : null,
        ];
    }

    private function connectionModeMetadata(string $liveSyncUrl, string $importUrl): array
    {
        return [
            'bootstrap' => [
                'label' => 'Account Bootstrap Sync',
                'description' => 'Import account identity, snapshot, open positions, pending orders, full historical deals, cash movements, and reconstructed closed trades once per account.',
                'endpoint' => $liveSyncUrl,
            ],
            'live' => [
                'label' => 'Live Incremental Sync',
                'description' => 'After bootstrap, sync account state, open positions, active pending orders, prices, and only new deals.',
                'endpoint' => $liveSyncUrl,
            ],
            'symbol_specs' => [
                'label' => 'Symbol Specs Sync',
                'description' => 'Sync broker contract specs only for missing or stale symbols requested by Ultrader.',
                'endpoint' => $liveSyncUrl,
                'helper' => 'Symbol specs are lazy/on-demand and are not part of account bootstrap.',
            ],
            'legacy_import' => [
                'label' => 'Legacy Import Endpoint',
                'description' => 'Reserved for future one-time import tooling and backward compatibility.',
                'endpoint' => $importUrl,
                'helper' => 'The current UltraSync package uses the EA bootstrap flow, not a separate HistoryImport script.',
            ],
        ];
    }

    private function portfolioSelectColumns(): array
    {
        $columns = ['id', 'user_id', 'name', 'is_default', 'connection_type', 'broker_platform', 'meta_api_account_id', 'last_sync_at', 'connection_status', 'currency'];

        foreach (['broker_server', 'mt5_sync_status', 'symbol_specs_status', 'last_synced_deal_ticket', 'last_synced_deal_time'] as $column) {
            if (Schema::hasColumn('portfolios', $column)) {
                $columns[] = $column;
            }
        }

        return $columns;
    }

    private function syncSessionStats(Portfolio $portfolio): array
    {
        if (! Schema::hasTable('mt5_sync_sessions')) {
            return [
                'bootstrap' => null,
                'symbol_specs' => null,
            ];
        }

        $toPayload = fn (?Mt5SyncSession $session) => $session ? [
            'id' => $session->id,
            'mode' => $session->mode,
            'status' => $session->status,
            'last_batch_number' => $session->last_batch_number,
            'total_batches' => $session->total_batches,
            'started_at' => $session->started_at?->toISOString(),
            'completed_at' => $session->completed_at?->toISOString(),
            'last_error' => $session->last_error,
            'metadata' => $session->metadata,
        ] : null;

        return [
            'bootstrap' => $toPayload(Mt5SyncSession::where('portfolio_id', $portfolio->id)->where('mode', 'bootstrap')->latest()->first()),
            'symbol_specs' => $toPayload(Mt5SyncSession::where('portfolio_id', $portfolio->id)->where('mode', 'symbol_specs')->latest()->first()),
        ];
    }

    /**
     * @return string[]
     */
    private function missingSpecsForExistingTrades(Portfolio $portfolio): array
    {
        if (! Schema::hasTable('symbol_specs')) {
            return [];
        }

        return Trade::query()
            ->where('portfolio_id', $portfolio->id)
            ->select('symbol')
            ->distinct()
            ->pluck('symbol')
            ->filter(fn (?string $symbol) => filled($symbol))
            ->map(fn (string $symbol) => strtoupper($symbol))
            ->filter(fn (string $symbol) => SymbolSpec::resolveForTrade(
                $portfolio->id,
                $symbol,
                SymbolSpec::canonicalize($symbol)
            ) === null)
            ->values()
            ->all();
    }

    private function mt5DownloadMetadata(?int $portfolioId = null): array
    {
        $readmeRouteParams = $portfolioId ? ['portfolio_id' => $portfolioId] : [];

        return [
            'package_url' => asset('downloads/mt5/ultrasync-v2.zip'),
            'ea_file_url' => asset('downloads/mt5/ultrasync-v2/webhookdata_v2_optimized.mq5'),
            'readme_url' => route('sync.readme', $readmeRouteParams),
            'raw_readme_url' => asset('downloads/mt5/ultrasync-v2/README.md'),
            'package_name' => 'ultrasync-v2.zip',
            'ea_file_name' => 'webhookdata_v2_optimized.mq5',
            'wine_installer_name' => 'install-ultrasync-wine.sh',
            'wine_installer_available' => File::exists(public_path('downloads/mt5/ultrasync-v2/install-ultrasync-wine.sh')),
            'include_folder' => 'Include/ultrade',
        ];
    }
}
