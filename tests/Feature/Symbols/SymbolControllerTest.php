<?php

namespace Tests\Feature\Symbols;

use App\Models\Portfolio;
use App\Models\SymbolSpec;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SymbolControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_symbols_page_requires_authentication(): void
    {
        $this->get(route('symbols.index'))->assertRedirect(route('login'));
    }

    public function test_symbols_page_renders_for_default_portfolio(): void
    {
        $user = User::factory()->create();
        $portfolio = $user->portfolios()->firstOrFail();

        $this->createTrade($portfolio, 'XAUUSD');

        $response = $this->actingAs($user)->get(route('symbols.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Symbols/Index')
            ->where('portfolio.id', $portfolio->id)
            ->where('symbolHealth.summary.total_trade_symbols', 1)
            ->where('symbolHealth.summary.missing_specs', 1)
            ->where('symbolHealth.symbols.data.0.symbol', 'XAUUSD')
            ->where('symbolHealth.symbols.data.0.status', 'missing')
            ->where('symbolHealth.symbols.meta.total', 1)
        );
    }

    public function test_symbols_page_paginates_symbol_inventory(): void
    {
        $user = User::factory()->create();
        $portfolio = $user->portfolios()->firstOrFail();

        foreach (range(1, 61) as $index) {
            $this->createSpec($portfolio, sprintf('FX%03d', $index));
        }

        $response = $this->actingAs($user)->get(route('symbols.index', [
            'portfolio_id' => $portfolio->id,
            'per_page' => 50,
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Symbols/Index')
            ->where('symbolHealth.summary.total_symbols', 61)
            ->where('symbolHealth.summary.total_broker_specs', 61)
            ->where('symbolHealth.symbols.meta.current_page', 1)
            ->where('symbolHealth.symbols.meta.last_page', 2)
            ->where('symbolHealth.symbols.meta.per_page', 50)
            ->where('symbolHealth.symbols.meta.total', 61)
            ->has('symbolHealth.symbols.data', 50)
        );
    }

    public function test_symbols_page_filters_symbol_inventory(): void
    {
        $user = User::factory()->create();
        $portfolio = $user->portfolios()->firstOrFail();

        $this->createTrade($portfolio, 'XAUUSD');
        $this->createSpec($portfolio, 'EURUSD');
        $this->createSpec($portfolio, 'GBPUSD', ['last_synced_at' => now()->subDays(45)]);

        $response = $this->actingAs($user)->get(route('symbols.index', [
            'portfolio_id' => $portfolio->id,
            'search' => 'xau',
            'status' => 'missing',
            'used' => 'yes',
            'per_page' => 25,
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Symbols/Index')
            ->where('filters.search', 'xau')
            ->where('filters.status', 'missing')
            ->where('filters.used', 'yes')
            ->where('filters.per_page', 25)
            ->where('symbolHealth.summary.total_symbols', 3)
            ->where('symbolHealth.symbols.meta.per_page', 25)
            ->where('symbolHealth.symbols.meta.total', 1)
            ->where('symbolHealth.symbols.data.0.symbol', 'XAUUSD')
            ->where('symbolHealth.symbols.data.0.status', 'missing')
        );
    }

    public function test_symbols_page_can_filter_unused_stale_specs(): void
    {
        $user = User::factory()->create();
        $portfolio = $user->portfolios()->firstOrFail();

        $this->createTrade($portfolio, 'XAUUSD');
        $this->createSpec($portfolio, 'EURUSD');
        $this->createSpec($portfolio, 'GBPUSD', ['last_synced_at' => now()->subDays(45)]);

        $response = $this->actingAs($user)->get(route('symbols.index', [
            'portfolio_id' => $portfolio->id,
            'status' => 'stale',
            'used' => 'no',
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Symbols/Index')
            ->where('symbolHealth.symbols.meta.total', 1)
            ->where('symbolHealth.symbols.data.0.symbol', 'GBPUSD')
            ->where('symbolHealth.symbols.data.0.status', 'stale')
            ->where('symbolHealth.symbols.data.0.is_used_in_trades', false)
        );
    }

    public function test_symbols_page_can_load_selected_portfolio(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create(['name' => 'Selected']);

        $response = $this->actingAs($user)->get(route('symbols.index', ['portfolio_id' => $portfolio->id]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Symbols/Index')
            ->where('portfolio.id', $portfolio->id)
            ->where('portfolio.name', 'Selected')
        );
    }

    public function test_symbols_page_rejects_another_users_portfolio(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $portfolio = Portfolio::factory()->for($owner)->create();

        $this->actingAs($intruder)
            ->get(route('symbols.index', ['portfolio_id' => $portfolio->id]))
            ->assertNotFound();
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
            'canonical_symbol' => $symbolKey,
            'contract_size' => 100000,
            'tick_size' => 0.00001,
            'tick_value' => 1,
            'point' => 0.00001,
            'digits' => 5,
            'volume_min' => 0.01,
            'volume_max' => 100,
            'volume_step' => 0.01,
            'profit_currency' => 'USD',
            'margin_currency' => 'USD',
            'base_currency' => 'FX',
            'quote_currency' => 'USD',
            'trade_calc_mode' => '0',
            'source' => 'mt5',
            'last_synced_at' => now(),
        ], $overrides));
    }
}
