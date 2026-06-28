<?php

namespace App\Models;

use App\Events\PortfolioFinancialSnapshotUpdated;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Portfolio extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'is_default',
        'balance',
        'credit',
        'currency',
        'connection_type',
        'broker_platform',
        'broker_name',
        'meta_api_account_id',
        'broker_server',
        'connection_status',
        'mt5_sync_status',
        'symbol_specs_status',
        'last_sync_at',
        'last_synced_deal_ticket',
        'last_synced_deal_time',
        'last_sync_error',
        'webhook_token',
        'broker_timezone',
        'broker_timezone_mode',
        'broker_timezone_offset',
        'broker_timezone_label',
        'broker_timezone_config',
        // equity & equity_last_updated_at sengaja tidak dimasukkan ke fillable
        // untuk memaksa penggunaan Explicit Domain API.
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'balance' => 'decimal:2',
        'credit' => 'decimal:2',
        'equity' => 'decimal:2',
        'equity_last_updated_at' => 'integer',
        'last_sync_at' => 'datetime',
        'last_synced_deal_time' => 'datetime',
        'broker_timezone' => 'integer',
        'broker_timezone_offset' => 'integer',
        'broker_timezone_config' => 'array',
    ];

    public function getBrokerTimezoneAttribute($value): int
    {
        if (($this->attributes['broker_timezone_mode'] ?? null) === 'new_york_close') {
            $newYorkTime = CarbonImmutable::now('UTC')->setTimezone('America/New_York');

            return $newYorkTime->isDST() ? 3 : 2;
        }

        $offset = $this->attributes['broker_timezone_offset'] ?? $value ?? 0;

        return max(-12, min(14, (int) $offset));
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'webhook_token',
    ];

    /**
     * Get the financial snapshot history (Audit Trail).
     */
    public function financialSnapshots()
    {
        return $this->hasMany(PortfolioFinancialSnapshot::class);
    }

    public function balanceLedgerEntries()
    {
        return $this->hasMany(BalanceLedgerEntry::class);
    }

    /**
     * Get the symbol specs for this portfolio.
     */
    public function symbolSpecs()
    {
        return $this->hasMany(SymbolSpec::class);
    }

    public function mt5SyncSessions()
    {
        return $this->hasMany(Mt5SyncSession::class);
    }

    public function brokerTimeObservations()
    {
        return $this->hasMany(BrokerTimeObservation::class);
    }

    public function latestBrokerTimeObservation()
    {
        return $this->hasOne(BrokerTimeObservation::class)->latestOfMany('observed_at_utc');
    }

    /**
     * Record an atomic financial snapshot (Balance + Equity).
     *
     * Berfungsi sebagai 'Event Logger' yang menjamin kebenaran historis data.
     * Setiap kali state berubah, sebuah log immutable akan dibuat.
     */
    public function recordFinancialSnapshot(float $balance, float $equity, int $timestamp, string $source, int $brokerSequence = 0): void
    {
        // 1. Simpan ke Append-Only Log (Immutable Truth) — tetap sinkron dalam transaksi
        $this->financialSnapshots()->create([
            'balance' => number_format($balance, 2, '.', ''),
            'credit' => number_format($this->credit ?? 0, 2, '.', ''),
            'equity' => number_format($equity, 2, '.', ''),
            'timestamp' => $timestamp,
            'source' => $source,
        ]);

        // 2. Broadcast untuk update UI — ditunda hingga transaksi commit.
        // Ini memastikan frontend tidak menerima state yang belum persisted.
        // Mengikuti pola yang sama dengan MT5 SyncService (DB::afterCommit).
        $portfolioSnapshot = $this;
        DB::afterCommit(function () use ($portfolioSnapshot, $balance, $equity, $timestamp, $source, $brokerSequence): void {
            event(new PortfolioFinancialSnapshotUpdated(
                $portfolioSnapshot,
                $balance,
                $equity,
                $timestamp,
                $source,
                $brokerSequence
            ));
        });
    }

    /**
     * Explicit Domain API untuk update Valuation (Equity).
     *
     * Keuntungan:
     * 1. Monotonic Check: Menjamin urutan data (ignore out-of-order packets).
     * 2. Atomic Update: Update nilai dan timestamp dalam satu operasi.
     * 3. Single Entry Point: Memudahkan audit dan debugging.
     */
    public function updateEquityFromBroker(float $equity, int $timestampMs): bool
    {
        // Ordering Guarantee menggunakan Milidetik (High Precision)
        if ($timestampMs < $this->equity_last_updated_at) {
            return false;
        }

        $this->attributes['equity'] = number_format($equity, 2, '.', '');
        $this->equity_last_updated_at = $timestampMs;

        return $this->save();
    }

    /**
     * Structural Guard: Mencegah mutasi langsung via attribute setter.
     * Developer dipaksa menggunakan updateEquityFromBroker().
     */
    public function setEquityAttribute($value)
    {
        if (! app()->bound('sync.mt5')) {
            throw new \RuntimeException(
                'Direct equity mutation forbidden. Use updateEquityFromBroker() within sync context.'
            );
        }

        $this->attributes['equity'] = $value;
    }

    /**
     * Get the user that owns the portfolio.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the trades for the portfolio.
     */
    public function trades()
    {
        return $this->hasMany(Trade::class);
    }

    /**
     * Get open trades for the portfolio.
     */
    public function openTrades()
    {
        return $this->hasMany(Trade::class)->where('status', 'open');
    }

    /**
     * Get closed trades for the portfolio.
     */
    public function closedTrades()
    {
        return $this->hasMany(Trade::class)->where('status', 'closed');
    }

    /**
     * Get the risk profiles for the portfolio.
     */
    public function riskProfiles()
    {
        return $this->hasMany(RiskProfile::class);
    }

    /**
     * Get the active risk profile for the portfolio.
     */
    public function activeRiskProfile()
    {
        return $this->hasOne(RiskProfile::class)->where('is_active', true)->latestOfMany();
    }

    /**
     * Get the risk calculations for the portfolio.
     */
    public function riskCalculations()
    {
        return $this->hasMany(RiskCalculation::class);
    }
}
