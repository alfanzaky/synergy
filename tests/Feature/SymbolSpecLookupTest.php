<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\SymbolSpec;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SymbolSpecLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_portfolio_exact_beats_global_exact(): void
    {
        $portfolio = Portfolio::factory()->create();
        $global = $this->createSpec(['symbol_key' => 'XAUUSD.M', 'tick_value' => 1.00]);
        $portfolioSpec = $this->createSpec([
            'portfolio_id' => $portfolio->id,
            'portfolio_scope' => $portfolio->id,
            'symbol_key' => 'XAUUSD.M',
            'tick_value' => 2.00,
        ]);

        $resolved = SymbolSpec::resolveForTrade($portfolio->id, 'XAUUSD.M', 'XAUUSD');

        $this->assertTrue($portfolioSpec->is($resolved));
        $this->assertFalse($global->is($resolved));
    }

    public function test_global_exact_used_when_portfolio_exact_missing(): void
    {
        $portfolio = Portfolio::factory()->create();
        $global = $this->createSpec(['symbol_key' => 'XAUUSD.M']);

        $resolved = SymbolSpec::resolveForTrade($portfolio->id, 'XAUUSD.M', 'XAUUSD');

        $this->assertTrue($global->is($resolved));
    }

    public function test_portfolio_canonical_fallback(): void
    {
        $portfolio = Portfolio::factory()->create();
        $portfolioSpec = $this->createSpec([
            'portfolio_id' => $portfolio->id,
            'portfolio_scope' => $portfolio->id,
            'symbol_key' => 'XAUUSD',
            'canonical_symbol' => 'XAUUSD',
        ]);

        $resolved = SymbolSpec::resolveForTrade($portfolio->id, 'XAUUSD.M', 'XAUUSD');

        $this->assertTrue($portfolioSpec->is($resolved));
    }

    public function test_global_canonical_fallback(): void
    {
        $portfolio = Portfolio::factory()->create();
        $global = $this->createSpec([
            'symbol_key' => 'XAUUSD',
            'canonical_symbol' => 'XAUUSD',
        ]);

        $resolved = SymbolSpec::resolveForTrade($portfolio->id, 'XAUUSD.M', 'XAUUSD');

        $this->assertTrue($global->is($resolved));
    }

    public function test_exact_symbol_beats_canonical_fallback(): void
    {
        $portfolio = Portfolio::factory()->create();
        $portfolioCanonical = $this->createSpec([
            'portfolio_id' => $portfolio->id,
            'portfolio_scope' => $portfolio->id,
            'symbol_key' => 'XAUUSD',
            'canonical_symbol' => 'XAUUSD',
        ]);
        $globalExact = $this->createSpec([
            'symbol_key' => 'XAUUSD.M',
            'canonical_symbol' => 'XAUUSD',
        ]);

        $resolved = SymbolSpec::resolveForTrade($portfolio->id, 'XAUUSD.M', 'XAUUSD');

        $this->assertTrue($globalExact->is($resolved));
        $this->assertFalse($portfolioCanonical->is($resolved));
    }

    public function test_duplicate_global_symbol_key_rejected(): void
    {
        $this->createSpec(['symbol_key' => 'XAUUSD']);

        $this->expectException(QueryException::class);

        $this->createSpec(['symbol_key' => 'XAUUSD']);
    }

    public function test_duplicate_portfolio_specific_symbol_key_rejected(): void
    {
        $portfolio = Portfolio::factory()->create();
        $attributes = [
            'portfolio_id' => $portfolio->id,
            'portfolio_scope' => $portfolio->id,
            'symbol_key' => 'XAUUSD.M',
        ];

        $this->createSpec($attributes);

        $this->expectException(QueryException::class);

        $this->createSpec($attributes);
    }

    private function createSpec(array $overrides = []): SymbolSpec
    {
        return SymbolSpec::create(array_merge([
            'portfolio_id' => null,
            'portfolio_scope' => 0,
            'symbol_original' => $overrides['symbol_key'] ?? 'XAUUSD',
            'symbol_key' => 'XAUUSD',
            'canonical_symbol' => 'XAUUSD',
            'contract_size' => 100,
            'tick_size' => 0.01,
            'tick_value' => 1.00,
            'point' => 0.01,
            'digits' => 2,
            'profit_currency' => 'USD',
            'base_currency' => 'XAU',
            'quote_currency' => 'USD',
            'source' => 'default',
        ], $overrides));
    }
}
