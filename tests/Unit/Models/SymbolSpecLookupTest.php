<?php

namespace Tests\Unit\Models;

use App\Models\Portfolio;
use App\Models\SymbolSpec;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SymbolSpecLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_canonicalize_strips_broker_suffixes()
    {
        $this->assertEquals('XAUUSD', SymbolSpec::canonicalize('XAUUSD.m'));
        $this->assertEquals('EURUSD', SymbolSpec::canonicalize('EURUSDc'));
        $this->assertEquals('BTCUSD', SymbolSpec::canonicalize('BTCUSD_pro'));
        $this->assertEquals('USDJPY', SymbolSpec::canonicalize('USDJPY-i'));
        $this->assertEquals('XAGUSD', SymbolSpec::canonicalize('XAGUSD'));
    }

    public function test_resolve_for_trade_cascade_logic()
    {
        $portfolio = Portfolio::factory()->create();
        $portfolioId = $portfolio->id;

        // 1. Setup exact portfolio match
        $spec1 = SymbolSpec::create([
            'portfolio_id' => $portfolioId,
            'portfolio_scope' => $portfolioId,
            'symbol_original' => 'XAUUSD.m',
            'symbol_key' => 'XAUUSD.M',
            'canonical_symbol' => 'XAUUSD',
            'contract_size' => 100,
            'tick_size' => 0.01,
            'tick_value' => 1,
            'source' => 'mt5',
        ]);

        // 2. Setup exact global match
        $spec2 = SymbolSpec::create([
            'portfolio_id' => null,
            'portfolio_scope' => 0,
            'symbol_original' => 'XAUUSD.m',
            'symbol_key' => 'XAUUSD.M',
            'canonical_symbol' => 'XAUUSD',
            'contract_size' => 100,
            'tick_size' => 0.02,
            'tick_value' => 2,
            'source' => 'mt5',
        ]);

        // 3. Setup canonical portfolio match
        $spec3 = SymbolSpec::create([
            'portfolio_id' => $portfolioId,
            'portfolio_scope' => $portfolioId,
            'symbol_original' => 'XAUUSD',
            'symbol_key' => 'XAUUSD',
            'canonical_symbol' => 'XAUUSD',
            'contract_size' => 100,
            'tick_size' => 0.03,
            'tick_value' => 3,
            'source' => 'mt5',
        ]);

        // 4. Setup canonical global match
        $spec4 = SymbolSpec::create([
            'portfolio_id' => null,
            'portfolio_scope' => 0,
            'symbol_original' => 'XAUUSD',
            'symbol_key' => 'XAUUSD',
            'canonical_symbol' => 'XAUUSD',
            'contract_size' => 100,
            'tick_size' => 0.04,
            'tick_value' => 4,
            'source' => 'mt5',
        ]);

        // Cascade test 1: Matches exact portfolio
        $resolved = SymbolSpec::resolveForTrade($portfolioId, 'XAUUSD.M', 'XAUUSD');
        $this->assertEquals($spec1->id, $resolved->id);

        // Delete level 1
        $spec1->delete();
        $resolved = SymbolSpec::resolveForTrade($portfolioId, 'XAUUSD.M', 'XAUUSD');
        $this->assertEquals($spec2->id, $resolved->id);

        // Delete level 2
        $spec2->delete();
        $resolved = SymbolSpec::resolveForTrade($portfolioId, 'XAUUSD.M', 'XAUUSD');
        $this->assertEquals($spec3->id, $resolved->id);

        // Delete level 3
        $spec3->delete();
        $resolved = SymbolSpec::resolveForTrade($portfolioId, 'XAUUSD.M', 'XAUUSD');
        $this->assertEquals($spec4->id, $resolved->id);

        // Test fallback returns null when none match
        $resolved = SymbolSpec::resolveForTrade($portfolioId, 'XYZ', 'XYZ');
        $this->assertNull($resolved);
    }
}
