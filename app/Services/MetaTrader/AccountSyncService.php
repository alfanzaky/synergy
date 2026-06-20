<?php

namespace App\Services\MetaTrader;

use App\Events\MT5DataStreamed;
use App\Models\Portfolio;
use App\Services\BalanceMutationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * AccountSyncService - Handles Portfolio Balance and Equity synchronization.
 */
class AccountSyncService
{
    public function __construct(
        private readonly BalanceMutationService $balanceMutation,
    ) {}

    /**
     * Update portfolio balance and connection status from MT5 account data.
     */
    public function sync(Portfolio $portfolio, array $data): void
    {
        // Authorize valuation (equity) mutation for this context
        app()->bind('sync.mt5', fn () => true);

        // ── Staleness Guard ──────────────────────────────────────────────────
        $timestamp = (int) ($data['timestamp'] ?? time());
        $isStale = (time() - $timestamp) > 30;

        // Check if payload contains account data (SyncData vs SyncOnlyPrices)
        $hasAccountData = isset($data['account']) || isset($data['balance']);

        if ($hasAccountData) {
            $rawCurrency = Mt5MoneyNormalizer::rawCurrencyFromPayload($data, $portfolio->currency);
            $displayCurrency = Mt5MoneyNormalizer::displayCurrency($rawCurrency);

            // 1. Ledger Update (Balance & Credit)
            $balance = Mt5MoneyNormalizer::normalize($data['account']['balance'] ?? $data['balance'] ?? 0, $rawCurrency);
            $credit = Mt5MoneyNormalizer::normalize($data['account']['credit'] ?? $data['credit'] ?? 0, $rawCurrency);

            $this->balanceMutation->overwriteFromBroker($portfolio->id, $balance);

            // Update credit and normalized display currency directly in portfolio.
            // Cent accounts such as USC are stored/displayed as USD after scaling.
            $portfolio->update([
                'credit' => $credit,
                'currency' => $displayCurrency,
            ]);

            // Keep the in-memory model aligned for recordFinancialSnapshot().
            $portfolio->forceFill([
                'credit' => $credit,
                'currency' => $displayCurrency,
            ]);

            // 2. Valuation Update (Equity) - Strictly broker-marked-to-market
            $equity = $portfolio->equity; // default to current
            $timestampMs = (int) ($data['broker_timestamp_ms'] ?? ($data['timestamp'] * 1000));

            // Cek apakah ada posisi terbuka (jika dikirim dalam payload)
            $hasOpenPositions = ! empty($data['positions']);

            if (! $isStale) {
                $incomingEquity = Mt5MoneyNormalizer::normalize(
                    $data['account']['equity'] ?? $data['equity'] ?? ($balance + $credit),
                    $rawCurrency
                );

                // Explicit Domain API with internal Milisecond Ordering Check
                $updated = $portfolio->updateEquityFromBroker($incomingEquity, $timestampMs);

                if ($updated) {
                    $equity = $incomingEquity;
                    Log::debug('AccountSyncService: Valuation updated', ['equity' => $equity, 'ms' => $timestampMs]);
                } else {
                    Log::debug('AccountSyncService: Stale packet ignored (Ordering Check)', ['ms' => $timestampMs, 'last' => $portfolio->equity_last_updated_at]);
                }
            }

            // INTEGRITY GUARD: Jika tidak ada posisi terbuka, Equity HARUS sama dengan Balance + Credit.
            // Kita paksa sinkronisasi ini meskipun paket dianggap stale untuk menjaga integritas data dashboard.
            $expectedEquity = $balance + $credit;
            if (! $hasOpenPositions && abs($equity - $expectedEquity) > 0.001) {
                $equity = $expectedEquity;
                $portfolio->updateEquityFromBroker($equity, $timestampMs);
                Log::info('AccountSyncService: Integrity Guard - Equity forced to match Balance + Credit (No Positions)', [
                    'portfolio_id' => $portfolio->id,
                    'balance' => $balance,
                    'credit' => $credit,
                ]);
            }

            // 3. Consolidated Atomic Snapshot & Audit Logging
            $portfolio->recordFinancialSnapshot(
                $balance,
                (float) $equity,
                $timestamp, // Keep seconds for historical log
                'mt5',
                (int) ($data['broker_sequence'] ?? 0)
            );
        }

        // 4. Connection Metadata - Always update to keep the 'Live' indicator green
        $connectionUpdate = [
            'connection_status' => 'connected',
            'last_sync_at' => now(),
            'connection_type' => $portfolio->connection_type === 'manual' ? 'broker' : $portfolio->connection_type,
        ];

        if (Schema::hasColumn('portfolios', 'last_sync_error')) {
            $connectionUpdate['last_sync_error'] = null;
        }

        DB::table('portfolios')->where('id', $portfolio->id)->update($connectionUpdate);
    }

    /**
     * Broadcast account info update to the frontend.
     */
    public function broadcast(Portfolio $portfolio, array $data): void
    {
        $rawCurrency = Mt5MoneyNormalizer::rawCurrencyFromPayload($data, $portfolio->currency);
        $displayCurrency = Mt5MoneyNormalizer::displayCurrency($rawCurrency);
        $balance = Mt5MoneyNormalizer::normalize($data['account']['balance'] ?? $data['balance'] ?? $portfolio->balance, $rawCurrency);
        $credit = Mt5MoneyNormalizer::normalize($data['account']['credit'] ?? $data['credit'] ?? $portfolio->credit, $rawCurrency);
        $equity = Mt5MoneyNormalizer::normalize($data['account']['equity'] ?? $data['equity'] ?? ($balance + $credit), $rawCurrency);

        MT5DataStreamed::dispatch($portfolio->id, 'account', [
            'balance' => (float) $balance,
            'credit' => (float) $credit,
            'equity' => (float) $equity,
            'profit' => Mt5MoneyNormalizer::normalize($data['account']['profit'] ?? $data['profit'] ?? 0, $rawCurrency),
            'margin' => Mt5MoneyNormalizer::normalize($data['account']['margin'] ?? $data['margin'] ?? 0, $rawCurrency),
            'free_margin' => Mt5MoneyNormalizer::normalize($data['account']['free_margin'] ?? $data['free_margin'] ?? 0, $rawCurrency),
            'currency' => $displayCurrency,
            'connected' => true,
            'broker_sequence' => $data['broker_sequence'] ?? 0,
            'broker_timestamp_ms' => $data['broker_timestamp_ms'] ?? 0,
        ]);
    }
}
