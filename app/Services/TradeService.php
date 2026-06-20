<?php

namespace App\Services;

use App\Enums\TradeStatus;
use App\Models\Portfolio;
use App\Models\SymbolSpec;
use App\Models\Trade;
use App\Services\Trading\PnlCalculatorService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class TradeService
{
    public function __construct(
        private readonly BalanceMutationService $balanceMutation,
        private readonly TimezoneService $timezoneService,
        private readonly PnlCalculatorService $pnlCalculator
    ) {}

    /**
     * Create a new trade.
     */
    public function createTrade(array $data): Trade
    {
        try {
            return DB::transaction(function () use ($data) {
                $trade = Trade::create([
                    'user_id' => $data['user_id'],
                    'portfolio_id' => $data['portfolio_id'],
                    'symbol' => strtoupper($data['symbol']),
                    'type' => $data['type'],
                    'volume' => $data['volume'],
                    'entry_price' => $data['entry_price'],
                    'exit_price' => null,
                    'status' => TradeStatus::OPEN,
                    'profit_loss' => null,
                    'opened_at' => isset($data['opened_at'])
                        ? $this->timezoneService->convertToWibForDb(Carbon::parse($data['opened_at']))
                        : $this->timezoneService->nowWibForDb(),
                    'closed_at' => null,
                    'notes' => $data['notes'] ?? null,
                ]);

                Log::info('Trade created', ['trade_id' => $trade->id, 'user_id' => $data['user_id']]);

                return $trade;
            });
        } catch (\Exception $e) {
            Log::error('Failed to create trade', ['error' => $e->getMessage(), 'data' => $data]);
            throw new \RuntimeException('Failed to create trade. Please try again.');
        }
    }

    /**
     * Create a new closed trade.
     */
    public function createClosedTrade(array $data): Trade
    {
        try {
            return DB::transaction(function () use ($data) {
                // STEP 1: Lock Portfolio DULU (Patuhi Global Lock Order: Portfolio → Trade).
                $portfolio = Portfolio::query()->lockForUpdate()->findOrFail($data['portfolio_id']);

                // STEP 2: Resolve Symbol Spec.
                $symbolKey = strtoupper($data['symbol']);
                $canonicalSymbol = SymbolSpec::canonicalize($symbolKey);
                $spec = $this->resolveSymbolSpec($portfolio->id, $symbolKey, $canonicalSymbol);

                if ($spec === null && $this->symbolSpecsAvailable() && empty($data['use_fallback_estimate'])) {
                    throw ValidationException::withMessages([
                        'symbol' => 'Symbol spec unavailable. Enable fallback estimate to proceed.'
                    ]);
                }

                // STEP 3: Hitung PnL dari values.
                $exitPrice = isset($data['exit_price']) ? (float) $data['exit_price'] : 0.0;
                $commission = isset($data['commission']) ? (float) $data['commission'] : 0.0;
                $swap = isset($data['swap']) ? (float) $data['swap'] : 0.0;
                
                $pnlResult = $this->pnlCalculator->calculate(
                    $data['type'],
                    (float) $data['entry_price'],
                    $exitPrice,
                    (float) $data['volume'],
                    $spec,
                    $commission,
                    $swap
                );

                $finalPnl = $pnlResult->netPnl;
                if (!empty($data['pnl_overridden']) && isset($data['profit_loss_override'])) {
                    $finalPnl = (float) $data['profit_loss_override'];
                }

                // STEP 4: Buat Trade CLOSED.
                $trade = Trade::create($this->filterTradeColumns([
                    'user_id' => $data['user_id'],
                    'portfolio_id' => $data['portfolio_id'],
                    'symbol' => $symbolKey,
                    'type' => $data['type'],
                    'volume' => $data['volume'],
                    'entry_price' => $data['entry_price'],
                    'exit_price' => $exitPrice,
                    'status' => TradeStatus::CLOSED,
                    
                    // Audit fields
                    'profit_loss' => $finalPnl,
                    'calculated_profit_loss' => $pnlResult->netPnl,
                    'gross_profit_loss' => $pnlResult->grossPnl,
                    'pnl_calculation_method' => $pnlResult->calculationMethod,
                    'pnl_overridden' => !empty($data['pnl_overridden']),
                    'profit_loss_override' => isset($data['profit_loss_override']) ? (float) $data['profit_loss_override'] : null,
                    'pnl_override_reason' => $data['pnl_override_reason'] ?? null,
                    'symbol_spec_id' => $pnlResult->symbolSpecId,
                    'pnl_warning' => $pnlResult->warning,
                    'commission' => $commission,
                    'swap' => $swap,
                    
                    'opened_at' => isset($data['opened_at'])
                        ? $this->timezoneService->convertToWibForDb(Carbon::parse($data['opened_at']))
                        : $this->timezoneService->nowWibForDb(),
                    'closed_at' => isset($data['closed_at'])
                        ? $this->timezoneService->convertToWibForDb(Carbon::parse($data['closed_at']))
                        : $this->timezoneService->nowWibForDb(),
                    'notes' => $data['notes'] ?? null,
                ]));

                // STEP 5: Delegasikan mutasi balance ke domain service.
                $this->balanceMutation->applyDelta($portfolio, $finalPnl, [
                    'trade_id' => $trade->id,
                    'source' => $this->balanceSourceForTrade($trade),
                    'warning' => $trade->pnl_warning,
                    'note' => "Closed manual trade {$trade->symbol}.",
                    'occurred_at' => $trade->closed_at ?? now(),
                ]);

                Log::info('Closed trade logged', [
                    'trade_id' => $trade->id,
                    'pnl' => $finalPnl,
                    'portfolio_id' => $portfolio->id,
                ]);

                return $trade->fresh();
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Failed to log closed trade', ['error' => $e->getMessage(), 'data' => $data]);
            throw new \RuntimeException('Failed to log closed trade. Please try again.');
        }
    }

    /**
     * Close a trade and calculate PnL.
     *
     * Lock Order (Global Protocol): Portfolio → Trade.
     * Semua transaksi yang menyentuh kedua tabel ini HARUS mengunci Portfolio
     * terlebih dahulu untuk mencegah deadlock dengan SyncService dan
     * RecalculatePortfolioBalance yang mengikuti urutan yang sama.
     *
     * Balance diupdate melalui BalanceMutationService::applyDelta() — tidak ada
     * logika mutasi saldo di luar domain service tersebut.
     */
    public function closeTrade(Trade $trade, array $exitData): Trade
    {
        if (! $trade->isOpen()) {
            throw new \InvalidArgumentException('Only open trades can be closed.');
        }

        try {
            return DB::transaction(function () use ($trade, $exitData) {
                // STEP 1: Kunci Portfolio DULU (Patuhi Global Lock Order: Portfolio → Trade).
                $portfolio = $trade->portfolio()->lockForUpdate()->firstOrFail();

                // STEP 2: Resolve Symbol Spec.
                $symbolKey = strtoupper($trade->symbol);
                $canonicalSymbol = SymbolSpec::canonicalize($symbolKey);
                $spec = $this->resolveSymbolSpec($portfolio->id, $symbolKey, $canonicalSymbol);

                if ($spec === null && $this->symbolSpecsAvailable() && empty($exitData['use_fallback_estimate'])) {
                    throw ValidationException::withMessages([
                        'symbol' => 'Symbol spec unavailable. Enable fallback estimate to proceed.'
                    ]);
                }

                // STEP 3: Hitung PnL.
                $exitPrice = (float) $exitData['exit_price'];
                $commission = isset($exitData['commission']) ? (float) $exitData['commission'] : 0.0;
                $swap = isset($exitData['swap']) ? (float) $exitData['swap'] : 0.0;
                
                $pnlResult = $this->pnlCalculator->calculate(
                    $trade->type,
                    (float) $trade->entry_price,
                    $exitPrice,
                    (float) $trade->volume,
                    $spec,
                    $commission,
                    $swap
                );

                $finalPnl = $pnlResult->netPnl;
                if (!empty($exitData['pnl_overridden']) && isset($exitData['profit_loss_override'])) {
                    $finalPnl = (float) $exitData['profit_loss_override'];
                }

                $trade->update($this->filterTradeColumns([
                    'exit_price' => $exitPrice,
                    'status' => TradeStatus::CLOSED,
                    
                    // Audit fields
                    'profit_loss' => $finalPnl,
                    'calculated_profit_loss' => $pnlResult->netPnl,
                    'gross_profit_loss' => $pnlResult->grossPnl,
                    'pnl_calculation_method' => $pnlResult->calculationMethod,
                    'pnl_overridden' => !empty($exitData['pnl_overridden']),
                    'profit_loss_override' => isset($exitData['profit_loss_override']) ? (float) $exitData['profit_loss_override'] : null,
                    'pnl_override_reason' => $exitData['pnl_override_reason'] ?? null,
                    'symbol_spec_id' => $pnlResult->symbolSpecId,
                    'pnl_warning' => $pnlResult->warning,
                    'commission' => $commission,
                    'swap' => $swap,
                    
                    'closed_at' => isset($exitData['closed_at'])
                        ? $this->timezoneService->convertToWibForDb(Carbon::parse($exitData['closed_at']))
                        : $this->timezoneService->nowWibForDb(),
                ]));

                // STEP 4: Delegasikan mutasi balance ke domain service.
                // applyDelta() skip otomatis untuk portfolio broker.
                $this->balanceMutation->applyDelta($portfolio, $finalPnl, [
                    'trade_id' => $trade->id,
                    'source' => $this->balanceSourceForTrade($trade),
                    'warning' => $trade->pnl_warning,
                    'note' => "Closed manual trade {$trade->symbol}.",
                    'occurred_at' => $trade->closed_at ?? now(),
                ]);

                Log::info('Trade closed', [
                    'trade_id' => $trade->id,
                    'pnl' => $finalPnl,
                    'portfolio_id' => $portfolio->id,
                ]);

                return $trade->fresh();
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Failed to close trade', ['error' => $e->getMessage(), 'trade_id' => $trade->id]);
            throw new \RuntimeException('Failed to close trade. Please try again.');
        }
    }



    /**
     * Get open trades for a user and portfolio with optional filters.
     *
     * @param  array{symbol?: string, type?: string}  $filters
     */
    public function getOpenTrades(int $userId, int $portfolioId, array $filters = []): Collection
    {
        $query = Trade::with('portfolio')
            ->where('user_id', $userId)
            ->where('portfolio_id', $portfolioId)
            ->where('status', TradeStatus::OPEN);

        if (! empty($filters['symbol'])) {
            $query->where('symbol', 'like', '%'.strtoupper($filters['symbol']).'%');
        }

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        return $query->orderBy('opened_at', 'desc')->limit(200)->get();
    }

    /**
     * Get closed trades for a user with filters.
     */
    public function getClosedTrades(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Trade::with('portfolio')
            ->withCount([
                'journalEntries as trade_reviews_count' => fn ($query) => $query->where('type', 'trade_review'),
            ])
            ->where('user_id', $userId)
            ->where('status', TradeStatus::CLOSED);

        // Filter berdasarkan portfolio aktif jika disediakan
        if (! empty($filters['portfolio_id'])) {
            $query->where('portfolio_id', $filters['portfolio_id']);
        }

        // Apply symbol filter
        if (! empty($filters['symbol'])) {
            $query->where('symbol', 'like', '%'.strtoupper($filters['symbol']).'%');
        }

        // Apply type filter
        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        // Apply date range filter
        if (! empty($filters['start_date'])) {
            $query->whereDate('closed_at', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $query->whereDate('closed_at', '<=', $filters['end_date']);
        }

        return $query->orderBy('closed_at', 'desc')->paginate($perPage);
    }

    /**
     * Update an open trade.
     */
    public function updateTrade(Trade $trade, array $data): Trade
    {
        if (! $trade->isOpen()) {
            throw new \InvalidArgumentException('Only open trades can be updated.');
        }

        try {
            $updateData = [];

            if (isset($data['symbol'])) {
                $updateData['symbol'] = strtoupper($data['symbol']);
            }

            if (isset($data['volume'])) {
                $updateData['volume'] = $data['volume'];
            }

            if (isset($data['entry_price'])) {
                $updateData['entry_price'] = $data['entry_price'];
            }

            if (isset($data['notes'])) {
                $updateData['notes'] = $data['notes'];
            }

            $trade->update($updateData);

            Log::info('Trade updated', ['trade_id' => $trade->id]);

            return $trade->fresh();
        } catch (\Exception $e) {
            Log::error('Failed to update trade', ['error' => $e->getMessage(), 'trade_id' => $trade->id]);
            throw new \RuntimeException('Failed to update trade. Please try again.');
        }
    }

    /**
     * Delete a trade.
     *
     * Jika trade yang dihapus berstatus CLOSED pada portfolio manual,
     * lakukan delta reversal (kurangi balance sebesar profit_loss trade tersebut)
     * di dalam transaksi yang sama. Lock Order: Portfolio → Trade.
     */
    public function deleteTrade(Trade $trade): void
    {
        try {
            $tradeId = $trade->id;
            $isClosed = $trade->isClosed();
            $pnl = (float) $trade->profit_loss;

            DB::transaction(function () use ($trade, $isClosed, $pnl) {
                if ($isClosed && $pnl != 0.0) {
                    // Lock Portfolio DULU (Global Lock Order: Portfolio → Trade)
                    $portfolio = $trade->portfolio()->lockForUpdate()->firstOrFail();

                    // Reverse delta: kurangi balance sebesar PnL trade yang dihapus
                    $this->balanceMutation->applyDelta($portfolio, -$pnl, [
                        'trade_id' => $trade->id,
                        'source' => 'manual_reversal',
                        'note' => "Reversed deleted trade {$trade->symbol}.",
                    ]);
                }

                $trade->delete();
            });

            Log::info('Trade deleted', ['trade_id' => $tradeId, 'pnl_reversed' => $isClosed ? $pnl : 0]);
        } catch (\Exception $e) {
            Log::error('Failed to delete trade', ['error' => $e->getMessage(), 'trade_id' => $trade->id]);
            throw new \RuntimeException('Failed to delete trade. Please try again.');
        }
    }

    private function balanceSourceForTrade(Trade $trade): string
    {
        if ($trade->pnl_overridden) {
            return 'override';
        }

        if ($trade->pnl_calculation_method === 'fallback') {
            return 'fallback';
        }

        return $trade->external_id || $trade->mt5_deal_ticket ? 'mt5' : 'manual';
    }

    private function resolveSymbolSpec(int $portfolioId, string $symbolKey, string $canonicalSymbol): ?SymbolSpec
    {
        if (! $this->symbolSpecsAvailable()) {
            return null;
        }

        return SymbolSpec::resolveForTrade($portfolioId, $symbolKey, $canonicalSymbol);
    }

    private function symbolSpecsAvailable(): bool
    {
        return Schema::hasTable('symbol_specs');
    }

    /**
     * Some legacy feature tests build a minimal trades table by hand. Keep the
     * domain service compatible with that harness while preserving all audit
     * fields in the real application schema.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function filterTradeColumns(array $attributes): array
    {
        $columns = array_flip(Schema::getColumnListing('trades'));

        return array_intersect_key($attributes, $columns);
    }
}
