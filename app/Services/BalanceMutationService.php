<?php

namespace App\Services;

use App\Enums\TradeStatus;
use App\Helpers\CacheHelper;
use App\Models\BalanceLedgerEntry;
use App\Models\BrokerTransaction;
use App\Models\Portfolio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * BalanceMutationService
 *
 * Single Domain Service untuk semua mutasi saldo portfolio.
 * Tidak ada kode lain yang boleh menulis ke kolom portfolios.balance
 * secara langsung — semua wajib melalui service ini.
 *
 * Strategi per tipe portfolio:
 *   - Manual  → Delta-based (increment/decrement) di dalam DB::transaction yang sama
 *   - Broker  → Full Sync overwrite dari data MT5 (overwriteFromBroker)
 *
 * Healing:
 *   - heal() digunakan oleh scheduled command sebagai corrective measure,
 *     bukan oleh alur request-response normal.
 */
class BalanceMutationService
{
    private const CACHE_TAG_PREFIX = 'user_portfolio';

    /**
     * Terapkan delta (selisih PnL) ke balance portfolio manual.
     *
     * HARUS dipanggil di dalam DB::transaction yang sama dengan mutasi trade,
     * dan SETELAH caller mengunci row portfolio dengan lockForUpdate().
     * Dengan cara ini, jika transaksi rollback, balance juga rollback.
     *
     * Skip otomatis untuk portfolio broker — balance-nya dikontrol oleh MT5.
     */
    public function applyDelta(Portfolio $portfolio, float $delta, array $context = []): void
    {
        if ($portfolio->connection_type === 'broker') {
            return;
        }

        if ($delta == 0.0) {
            return;
        }

        $balanceBefore = (float) $portfolio->balance;
        $balanceAfter = $balanceBefore + $delta;

        $portfolio->increment('balance', $delta);
        $portfolio->forceFill(['balance' => $balanceAfter]);

        Log::debug('BalanceMutationService: delta diterapkan', [
            'portfolio_id' => $portfolio->id,
            'delta' => $delta,
        ]);

        $this->recordLedger($portfolio, $delta, $balanceBefore, $balanceAfter, array_merge([
            'source' => 'manual',
        ], $context));

        $portfolio->recordFinancialSnapshot(
            $balanceAfter,
            (float) $portfolio->equity,
            time(),
            $context['source'] ?? 'manual'
        );
    }

    /**
     * Timpa balance portfolio broker dengan data langsung dari MT5.
     *
     * Dipanggil oleh SyncService di dalam transaksi singkatnya sendiri.
     * Menggunakan DB::table() (bukan Eloquent) untuk menghindari
     * observer event yang tidak relevan saat sync broker.
     */
    public function overwriteFromBroker(int $portfolioId, float $balance): void
    {
        $portfolio = Portfolio::findOrFail($portfolioId);
        $balanceBefore = (float) $portfolio->balance;
        $portfolio->update(['balance' => $balance]);

        $delta = $balance - $balanceBefore;

        if ($delta != 0.0) {
            $this->recordLedger($portfolio, $delta, $balanceBefore, $balance, [
                'source' => 'mt5',
                'note' => 'MT5 account balance overwrite.',
            ]);
        }

        Log::debug('BalanceMutationService: broker balance sync', [
            'portfolio_id' => $portfolioId,
            'balance' => $balance,
        ]);
    }

    /**
     * Healing: hitung ulang balance dari SUM semua closed trades.
     *
     * Hanya untuk portfolio manual. Dirancang untuk dipanggil oleh:
     *   1. Scheduled command (HealPortfolioBalance) — sebagai drift correction
     *   2. Setelah bulk import (HistoryImportController) — sebagai post-import sync
     *
     * TIDAK BOLEH dipanggil on-demand per HTTP request karena SUM query
     * bisa lambat pada portfolio dengan ribuan trade.
     *
     * Strategi dua fase untuk meminimalkan durasi lock:
     *   Fase 1 (tanpa lock): Hitung SUM — bisa lambat, tidak butuh lock
     *   Fase 2 (critical section pendek): Lock portfolio, update balance, commit
     */
    public function heal(int $portfolioId): void
    {
        $portfolio = Portfolio::findOrFail($portfolioId);

        if ($portfolio->connection_type === 'broker') {
            Log::debug('BalanceMutationService: heal di-skip (portfolio broker)', [
                'portfolio_id' => $portfolioId,
            ]);

            return;
        }

        // Fase 1: Hitung semua komponen di luar lock — operasi bisa lambat
        // Formula: Balance = Closed PnL + Deposits - Withdrawals
        $totalPnL = $portfolio->trades()
            ->where('status', TradeStatus::CLOSED)
            ->sum('profit_loss');

        $totalDeposits = BrokerTransaction::where('portfolio_id', $portfolioId)
            ->where('type', 'deposit')
            ->sum('amount');

        $totalWithdrawals = BrokerTransaction::where('portfolio_id', $portfolioId)
            ->where('type', 'withdrawal')
            ->sum('amount');

        $healedBalance = $totalPnL + $totalDeposits - $totalWithdrawals;

        // Fase 2: Critical section singkat — lock portfolio, update, commit
        $balanceBefore = (float) $portfolio->balance;

        DB::transaction(function () use ($portfolioId, $healedBalance, $portfolio) {
            Portfolio::where('id', $portfolioId)->lockForUpdate()->firstOrFail();

            $portfolio->update(['balance' => $healedBalance]);
        });

        // Flush cache di luar transaksi
        $cacheTag = self::CACHE_TAG_PREFIX.':'.$portfolio->user_id;
        CacheHelper::flushTags([$cacheTag]);

        Log::info('BalanceMutationService: heal selesai', [
            'portfolio_id' => $portfolioId,
            'closed_pnl' => $totalPnL,
            'deposits' => $totalDeposits,
            'withdrawals' => $totalWithdrawals,
            'new_balance' => $healedBalance,
        ]);

        $portfolio->recordFinancialSnapshot(
            (float) $healedBalance,
            (float) $portfolio->equity,
            time(),
            'heal'
        );

        $delta = (float) $healedBalance - $balanceBefore;

        if ($delta != 0.0) {
            $this->recordLedger($portfolio, $delta, $balanceBefore, (float) $healedBalance, [
                'source' => 'heal',
                'note' => 'Portfolio balance healed from closed trades and cash-flow transactions.',
            ]);
        }
    }

    private function recordLedger(
        Portfolio $portfolio,
        float $delta,
        ?float $balanceBefore,
        ?float $balanceAfter,
        array $context
    ): void {
        if (! Schema::hasTable('balance_ledger_entries')) {
            return;
        }

        BalanceLedgerEntry::create([
            'user_id' => $portfolio->user_id,
            'portfolio_id' => $portfolio->id,
            'trade_id' => $context['trade_id'] ?? null,
            'delta' => $delta,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'source' => $context['source'] ?? 'manual',
            'note' => $context['note'] ?? null,
            'warning' => $context['warning'] ?? null,
            'occurred_at' => $context['occurred_at'] ?? now(),
        ]);
    }
}
