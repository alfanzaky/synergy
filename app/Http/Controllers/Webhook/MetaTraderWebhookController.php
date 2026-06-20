<?php

namespace App\Http\Controllers\Webhook;

use App\Events\MT5DataStreamed;
use App\Http\Controllers\Controller;
use App\Jobs\BootstrapSyncJob;
use App\Jobs\LiveSyncJob;
use App\Jobs\SymbolSpecsSyncJob;
use App\Jobs\SyncMT5DataJob;
use App\Models\Mt5RawEvent;
use App\Models\Mt5SyncSession;
use App\Models\Portfolio;
use App\Models\SymbolSpec;
use App\Services\MetaTrader\BrokerTimeObservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MetaTraderWebhookController extends Controller
{
    /**
     * TTL cache payload dalam detik.
     * Harus lebih besar dari total lifetime job (3 tries × 60s + backoff = 270s).
     */
    private const CACHE_TTL = 300;

    /**
     * Handle incoming data from MT5 EA.
     */
    public function handle(Request $request): JsonResponse
    {
        $token = $request->header('X-Webhook-Token') ?? $request->get('webhook_token');

        if (! $token) {
            return response()->json(['error' => 'No token provided'], 401);
        }

        $portfolio = Portfolio::where('webhook_token', $token)->first();

        if (! $portfolio) {
            Log::warning('MT5 Webhook: Invalid token attempt', [
                'token_preview' => Str::mask($token, '*', 4),
                'ip' => $request->ip(),
            ]);

            return response()->json(['error' => 'Invalid token'], 401);
        }

        $data = $request->all();
        $payloadId = (string) Str::uuid();
        $payloadType = $this->payloadType($data);

        $this->touchPortfolioForPayload($portfolio, $data, $payloadType);
        app(BrokerTimeObservationService::class)->recordFromPayload($portfolio, $data, $payloadType);

        // ── 1. Audit Phase 1: Persist Raw Event ──────────────────────────────
        // Simpan jejak mentah untuk audit, replayability, dan gap detection.
        $rawEvent = $this->persistRawEvent($portfolio, $data, $payloadType);

        // ── 2. Cache untuk live latest-wins jobs ─────────────────────────────
        $cacheKey = "mt5_payload_{$portfolio->id}_{$payloadId}";
        $mainKey = "mt5_payload_{$portfolio->id}";
        $latestKey = "mt5_latest_ingested_payload_id_{$portfolio->id}";

        $cacheData = ['timestamp' => now()->toISOString(), 'payload' => $data];
        if ($this->usesLatestWinsCache($payloadType)) {
            Cache::put($cacheKey, $cacheData, self::CACHE_TTL);
            Cache::put($mainKey, $cacheData, self::CACHE_TTL);
            Cache::put($latestKey, $payloadId, self::CACHE_TTL);
        }

        // ── 3. Audit Phase 2: Selective Broadcasting ─────────────────────────
        // Data STATEFUL (Account/Trades) dipindahkan ke SyncService afterCommit.
        // Data PRICE tetap di sini untuk latensi terendah (Low Latency).
        if (! empty($data['symbols'])) {
            $symbols = collect($data['symbols'])->map(fn ($s) => [
                'symbol' => $s['symbol'] ?? null,
                'bid' => $s['bid'] ?? $s['price'] ?? 0,
                'ask' => $s['ask'] ?? 0,
                'price' => $s['bid'] ?? $s['price'] ?? 0,
            ])->filter(fn ($s) => $s['symbol'])->values()->all();

            MT5DataStreamed::dispatch($portfolio->id, 'prices', [
                'symbols' => $symbols,
                'broker_sequence' => $data['broker_sequence'] ?? 0,
                'broker_timestamp_ms' => $data['broker_timestamp_ms'] ?? 0,
            ]);
        }

        // ── 4. Dispatch mode-specific job ───────────────────────────────────
        $queued = false;
        try {
            match ($payloadType) {
                'bootstrap_history_batch' => BootstrapSyncJob::dispatch($rawEvent->id),
                'symbol_specs' => SymbolSpecsSyncJob::dispatch($rawEvent->id),
                'live_sync' => LiveSyncJob::dispatch($portfolio->id, $payloadId),
                'hello', 'heartbeat' => null,
                default => SyncMT5DataJob::dispatch($portfolio->id, $payloadId),
            };

            $queued = ! in_array($payloadType, ['hello', 'heartbeat'], true);
        } catch (\Throwable $e) {
            Cache::forget($cacheKey);
            Cache::forget($latestKey);

            Log::error('MT5 Webhook: Job dispatch failed, cache cleaned up', [
                'portfolio_id' => $portfolio->id,
                'payload_id' => $payloadId,
                'exception' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Failed to queue sync job', 'queued' => false], 500);
        }

        return response()->json([
            'success' => true,
            'queued' => $queued,
            'payload_id' => $payloadId,
            'mode' => $payloadType,
            'sync_plan' => $this->syncPlan($portfolio),
            'request_symbol_specs' => $this->missingSymbolSpecs($portfolio, $data),
        ]);
    }

    private function payloadType(array $data): string
    {
        return (string) ($data['type'] ?? $data['event_type'] ?? 'sync');
    }

    private function usesLatestWinsCache(string $payloadType): bool
    {
        return in_array($payloadType, ['sync', 'price', 'live_sync'], true);
    }

    private function persistRawEvent(Portfolio $portfolio, array $data, string $payloadType): Mt5RawEvent
    {
        return Mt5RawEvent::updateOrCreate(
            [
                'portfolio_id' => $portfolio->id,
                'broker_sequence' => $this->brokerSequence($data, $payloadType),
            ],
            [
                'event_type' => $payloadType,
                'payload' => $data,
                'broker_timestamp_ms' => $data['broker_timestamp_ms'] ?? 0,
            ]
        );
    }

    private function brokerSequence(array $data, string $payloadType): int
    {
        if (isset($data['broker_sequence'])) {
            return (int) $data['broker_sequence'];
        }

        $batchNumber = $data['batch_number'] ?? $data['batch'] ?? '';
        $totalBatches = $data['total_batches'] ?? '';
        $historyCount = count($data['history'] ?? $data['deals'] ?? []);
        $payloadHash = $payloadType === 'bootstrap_history_batch'
            ? md5(json_encode($data['history'] ?? $data['deals'] ?? []))
            : '';

        $fingerprint = implode(':', [
            $payloadType,
            $data['session_id'] ?? '',
            $batchNumber,
            $totalBatches,
            $data['account_login'] ?? data_get($data, 'account.login') ?? '',
            $data['cursor'] ?? '',
            json_encode($data['deal_range'] ?? []),
            $historyCount,
            $payloadHash,
        ]);

        return (int) sprintf('%u', crc32($fingerprint));
    }

    private function touchPortfolioForPayload(Portfolio $portfolio, array $data, string $payloadType): void
    {
        $updates = [
            'last_sync_at' => now(),
            'connection_type' => $portfolio->connection_type === 'manual' ? 'broker' : $portfolio->connection_type,
            'broker_platform' => 'mt5',
        ];

        $accountLogin = data_get($data, 'account.login')
            ?? data_get($data, 'account.number')
            ?? data_get($data, 'login')
            ?? data_get($data, 'account_login')
            ?? data_get($data, 'account_number');
        $server = data_get($data, 'account.server') ?? $data['server'] ?? $data['broker_server'] ?? null;

        if ($accountLogin) {
            $updates['meta_api_account_id'] = (string) $accountLogin;
        }

        if ($server) {
            $updates['broker_server'] = (string) $server;
        }

        if (Schema::hasColumn('portfolios', 'mt5_sync_status')) {
            $updates['mt5_sync_status'] = match ($payloadType) {
                'bootstrap_history_batch' => 'bootstrap_running',
                'live_sync', 'sync', 'price', 'heartbeat' => $portfolio->mt5_sync_status === 'pending_bootstrap'
                    ? 'pending_bootstrap'
                    : 'active',
                default => $portfolio->mt5_sync_status ?: 'pending_bootstrap',
            };
        }

        DB::table('portfolios')->where('id', $portfolio->id)->update($updates);
        $portfolio->forceFill($updates);
    }

    private function syncPlan(Portfolio $portfolio): array
    {
        $hasCompletedBootstrap = Schema::hasTable('mt5_sync_sessions')
            && Mt5SyncSession::query()
                ->where('portfolio_id', $portfolio->id)
                ->where('mode', 'bootstrap')
                ->where('status', 'completed')
                ->exists();

        $status = Schema::hasColumn('portfolios', 'mt5_sync_status')
            ? ($portfolio->mt5_sync_status ?: 'pending_bootstrap')
            : ($hasCompletedBootstrap ? 'active' : 'pending_bootstrap');

        $bootstrapRequired = ! $hasCompletedBootstrap
            || in_array($status, ['pending_bootstrap', 'failed', 'stale'], true);

        return [
            'bootstrap_required' => $bootstrapRequired,
            'next_mode' => $bootstrapRequired ? 'bootstrap' : 'live',
            'symbol_specs_mode' => 'on_demand',
            'force_resync_available' => true,
        ];
    }

    /**
     * @return string[]
     */
    private function missingSymbolSpecs(Portfolio $portfolio, array $data): array
    {
        if (! Schema::hasTable('symbol_specs')) {
            return [];
        }

        $symbols = collect($data['positions'] ?? [])
            ->pluck('symbol')
            ->merge(collect($data['history'] ?? [])->pluck('symbol'))
            ->merge(collect($data['deals'] ?? [])->pluck('symbol'))
            ->filter()
            ->map(fn ($symbol) => strtoupper((string) $symbol))
            ->unique()
            ->values();

        return $symbols
            ->filter(function (string $symbol) use ($portfolio): bool {
                return SymbolSpec::resolveForTrade(
                    $portfolio->id,
                    $symbol,
                    SymbolSpec::canonicalize($symbol)
                ) === null;
            })
            ->values()
            ->all();
    }
}
