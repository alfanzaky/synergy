<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SymbolSpec extends Model
{
    use HasFactory;

    protected $fillable = [
        'portfolio_id',
        'portfolio_scope',
        'broker_server',
        'symbol_original',
        'symbol_key',
        'canonical_symbol',
        'contract_size',
        'tick_size',
        'tick_value',
        'volume_min',
        'volume_max',
        'volume_step',
        'point',
        'digits',
        'profit_currency',
        'margin_currency',
        'base_currency',
        'quote_currency',
        'trade_calc_mode',
        'raw_payload',
        'source',
        'last_synced_at',
    ];

    protected $casts = [
        'contract_size' => 'decimal:8',
        'tick_size' => 'decimal:8',
        'tick_value' => 'decimal:8',
        'volume_min' => 'decimal:8',
        'volume_max' => 'decimal:8',
        'volume_step' => 'decimal:8',
        'point' => 'decimal:8',
        'digits' => 'integer',
        'raw_payload' => 'array',
        'last_synced_at' => 'datetime',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Handle portfolio_scope for unique index logic
        static::creating(function ($spec) {
            if (! isset($spec->portfolio_scope)) {
                $spec->portfolio_scope = $spec->portfolio_id ?? 0;
            }
        });

        static::updating(function ($spec) {
            if ($spec->isDirty('portfolio_id')) {
                $spec->portfolio_scope = $spec->portfolio_id ?? 0;
            }
        });
    }

    /**
     * Relationship to Portfolio.
     */
    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

    /**
     * Normalize raw broker symbol to a family name.
     * e.g., XAUUSD.m -> XAUUSD, EURUSDc -> EURUSD, BTCUSD_pro -> BTCUSD
     */
    public static function canonicalize(string $symbol): string
    {
        $symbol = strtoupper($symbol);

        // Strip common broker suffixes
        $symbol = preg_replace('/[._-](m|pro|i|c|ecn|raw|stp|std)$/i', '', $symbol);
        $symbol = preg_replace('/(m|c)$/i', '', $symbol); // sometimes no separator like EURUSDc

        return $symbol;
    }

    /**
     * Resolve the best symbol spec based on the 5-level cascade.
     */
    public static function resolveForTrade(int $portfolioId, string $symbolKey, string $canonicalSymbol, ?string $brokerSymbol = null): ?self
    {
        // 0. Exact broker symbol match for portfolio
        if ($brokerSymbol) {
            $spec = self::where('portfolio_scope', $portfolioId)->where('symbol_original', $brokerSymbol)->first();
            if ($spec) {
                return $spec;
            }
        }

        // 1. Exact match for portfolio
        $spec = self::where('portfolio_scope', $portfolioId)->where('symbol_key', $symbolKey)->first();
        if ($spec) {
            return $spec;
        }

        // 2. Exact match global
        $spec = self::where('portfolio_scope', 0)->where('symbol_key', $symbolKey)->first();
        if ($spec) {
            return $spec;
        }

        // 3. Canonical match for portfolio
        $spec = self::where('portfolio_scope', $portfolioId)->where('canonical_symbol', $canonicalSymbol)->first();
        if ($spec) {
            return $spec;
        }

        // 4. Canonical match global
        $spec = self::where('portfolio_scope', 0)->where('canonical_symbol', $canonicalSymbol)->first();
        if ($spec) {
            return $spec;
        }

        // 5. No match
        return null;
    }

    /**
     * Get the confidence label for this spec.
     */
    public function confidenceLabel(): string
    {
        if ($this->source === 'mt5' || $this->portfolio_id !== null) {
            return 'broker_spec';
        }

        return 'default_estimate';
    }
}
