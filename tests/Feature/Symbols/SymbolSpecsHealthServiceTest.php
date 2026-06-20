<?php

namespace Tests\Feature\Symbols;

use App\Models\Portfolio;
use App\Models\SymbolSpec;
use App\Models\Trade;
use App\Services\Symbols\SymbolSpecsHealthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SymbolSpecsHealthServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_marks_trade_symbols_without_specs_as_missing(): void
    {
        $portfolio = Portfolio::factory()->create();

        $this->createTrade($portfolio, 'XAUUSD.m');

        $health = app(SymbolSpecsHealthService::class)->forPortfolio($portfolio);

        $this->assertSame(1, $health['summary']['total_symbols']);
        $this->assertSame(1, $health['summary']['total_trade_symbols']);
        $this->assertSame(0, $health['summary']['total_broker_specs']);
        $this->assertSame(1, $health['summary']['missing_specs']);
        $this->assertSame('XAUUSD.M', $health['symbols'][0]['symbol']);
        $this->assertSame('missing', $health['symbols'][0]['status']);
        $this->assertFalse($health['symbols'][0]['has_specs']);
        $this->assertTrue($health['symbols'][0]['is_used_in_trades']);
    }

    public function test_it_marks_exact_symbol_specs_as_synced_without_merging_suffixes(): void
    {
        $portfolio = Portfolio::factory()->create(['broker_server' => 'Demo-Server']);

        $this->createTrade($portfolio, 'XAUUSD');
        $this->createTrade($portfolio, 'XAUUSD.m');
        $this->createSpec($portfolio, 'XAUUSD.m');

        $health = app(SymbolSpecsHealthService::class)->forPortfolio($portfolio);
        $symbols = collect($health['symbols'])->keyBy('symbol');

        $this->assertSame(2, $health['summary']['total_symbols']);
        $this->assertSame(2, $health['summary']['total_trade_symbols']);
        $this->assertSame(1, $health['summary']['total_broker_specs']);
        $this->assertSame(1, $health['summary']['synced_specs']);
        $this->assertSame(1, $health['summary']['missing_specs']);

        $this->assertSame('missing', $symbols->get('XAUUSD')['status']);
        $this->assertSame('synced', $symbols->get('XAUUSD.M')['status']);
        $this->assertSame('XAUUSD', $symbols->get('XAUUSD.M')['canonical_symbol']);
    }

    public function test_it_includes_synced_broker_specs_that_do_not_have_trades_yet(): void
    {
        $portfolio = Portfolio::factory()->create(['broker_server' => 'Demo-Server']);

        $this->createTrade($portfolio, 'XAUUSD');
        $this->createSpec($portfolio, 'XAUUSD');
        $this->createSpec($portfolio, 'EURUSD');
        $this->createSpec($portfolio, 'GBPUSD');

        $health = app(SymbolSpecsHealthService::class)->forPortfolio($portfolio);
        $symbols = collect($health['symbols'])->keyBy('symbol');

        $this->assertSame(3, $health['summary']['total_symbols']);
        $this->assertSame(1, $health['summary']['total_trade_symbols']);
        $this->assertSame(3, $health['summary']['total_broker_specs']);
        $this->assertSame(3, $health['summary']['synced_specs']);
        $this->assertSame(0, $health['summary']['missing_specs']);

        $this->assertSame(1, $symbols->get('XAUUSD')['trade_count']);
        $this->assertTrue($symbols->get('XAUUSD')['is_used_in_trades']);

        $this->assertSame(0, $symbols->get('EURUSD')['trade_count']);
        $this->assertFalse($symbols->get('EURUSD')['is_used_in_trades']);
        $this->assertSame('synced', $symbols->get('EURUSD')['status']);

        $this->assertSame(0, $symbols->get('GBPUSD')['trade_count']);
        $this->assertFalse($symbols->get('GBPUSD')['is_used_in_trades']);
        $this->assertSame('synced', $symbols->get('GBPUSD')['status']);
    }

    public function test_it_marks_old_specs_as_stale(): void
    {
        $portfolio = Portfolio::factory()->create();

        $this->createTrade($portfolio, 'EURUSD');
        $this->createSpec($portfolio, 'EURUSD', ['last_synced_at' => now()->subDays(45)]);

        $health = app(SymbolSpecsHealthService::class)->forPortfolio($portfolio);

        $this->assertSame(1, $health['summary']['stale_specs']);
        $this->assertSame('stale', $health['symbols'][0]['status']);
    }

    private function createTrade(Portfolio $portfolio, string $symbol): Trade
    {
        return Trade::withoutEvents(fn () => Trade::create([
            'user_id' => $portfolio->user_id,
            'portfolio_id' => $portfolio->id,
            'symbol' => $symbol,
            'type' => 'buy',
            'volume' => 0.10,
            'entry_price' => 2000,
            'exit_price' => 2010,
            'status' => 'closed',
            'profit_loss' => 100,
            'opened_at' => now()->subHours(2),
            'closed_at' => now()->subHour(),
        ]));
    }

    private function createSpec(Portfolio $portfolio, string $symbol, array $overrides = []): SymbolSpec
    {
        $symbolKey = strtoupper($symbol);

        return SymbolSpec::create(array_merge([
            'portfolio_id' => $portfolio->id,
            'portfolio_scope' => $portfolio->id,
            'broker_server' => $portfolio->broker_server,
            'symbol_original' => $symbolKey,
            'symbol_key' => $symbolKey,
            'canonical_symbol' => SymbolSpec::canonicalize($symbolKey),
            'contract_size' => 100,
            'tick_size' => 0.01,
            'tick_value' => 1,
            'point' => 0.01,
            'digits' => 2,
            'volume_min' => 0.01,
            'volume_max' => 100,
            'volume_step' => 0.01,
            'profit_currency' => 'USD',
            'margin_currency' => 'USD',
            'base_currency' => 'XAU',
            'quote_currency' => 'USD',
            'trade_calc_mode' => '2',
            'source' => 'mt5',
            'last_synced_at' => now(),
        ], $overrides));
    }
}
