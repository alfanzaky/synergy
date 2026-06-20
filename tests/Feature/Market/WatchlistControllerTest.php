<?php

namespace Tests\Feature\Market;

use App\Models\Portfolio;
use App\Models\Symbol;
use App\Models\SymbolSpec;
use App\Models\User;
use App\Models\Watchlist;
use App\Models\WatchlistItem;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WatchlistControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_user_can_view_watchlist_index(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('watchlists.index'));

        $response->assertStatus(200);

        // Assert that the default watchlist was created
        $this->assertDatabaseHas('watchlists', [
            'user_id' => $user->id,
            'name' => 'My Watchlist',
        ]);
    }

    public function test_watchlist_items_include_broker_symbol_specs_for_default_portfolio(): void
    {
        $user = User::factory()->create();
        $portfolio = $user->portfolios()->firstOrFail();
        $watchlist = Watchlist::factory()->create(['user_id' => $user->id, 'name' => 'Metals']);
        $symbol = Symbol::factory()->create(['symbol' => 'XAUUSD', 'type' => 'metal']);

        WatchlistItem::factory()->create([
            'watchlist_id' => $watchlist->id,
            'symbol_id' => $symbol->id,
        ]);

        $this->createSpec($portfolio, 'XAUUSD.M', [
            'symbol_original' => 'XAUUSD.m',
            'canonical_symbol' => 'XAUUSD',
            'contract_size' => 100,
            'tick_size' => 0.01,
            'tick_value' => 1,
            'point' => 0.01,
            'digits' => 2,
            'volume_min' => 0.01,
            'volume_step' => 0.01,
            'volume_max' => 100,
            'raw_payload' => ['symbol' => 'XAUUSD.m'],
        ]);

        $response = $this->actingAs($user)->get(route('watchlists.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Market/Watchlist/Index')
            ->where('portfolio.id', $portfolio->id)
            ->where('watchlists.data.0.items.0.display_symbol', 'XAUUSD.m')
            ->where('watchlists.data.0.items.0.canonical_symbol', 'XAUUSD')
            ->where('watchlists.data.0.items.0.broker_spec_status', 'synced')
            ->where('watchlists.data.0.items.0.broker_spec_match', 'canonical_portfolio')
            ->where('watchlists.data.0.items.0.broker_spec.contract_size', 100)
            ->where('watchlists.data.0.items.0.broker_spec.tick_value', 1)
            ->where('watchlists.data.0.items.0.broker_spec.raw_payload.symbol', 'XAUUSD.m')
        );
    }

    public function test_watchlist_symbol_specs_do_not_leak_from_another_user_portfolio(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherPortfolio = $otherUser->portfolios()->firstOrFail();
        $watchlist = Watchlist::factory()->create(['user_id' => $user->id]);
        $symbol = Symbol::factory()->create(['symbol' => 'XAUUSD', 'type' => 'metal']);

        WatchlistItem::factory()->create([
            'watchlist_id' => $watchlist->id,
            'symbol_id' => $symbol->id,
        ]);

        $this->createSpec($otherPortfolio, 'XAUUSD.M', [
            'symbol_original' => 'XAUUSD.m',
            'canonical_symbol' => 'XAUUSD',
            'raw_payload' => ['symbol' => 'XAUUSD.m'],
        ]);

        $response = $this->actingAs($user)->get(route('watchlists.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Market/Watchlist/Index')
            ->where('watchlists.data.0.items.0.display_symbol', 'XAUUSD')
            ->where('watchlists.data.0.items.0.broker_spec_status', 'missing')
            ->where('watchlists.data.0.items.0.broker_spec_match', 'missing')
            ->where('watchlists.data.0.items.0.broker_spec', null)
        );
    }

    public function test_watchlist_items_mark_stale_broker_specs(): void
    {
        $user = User::factory()->create();
        $portfolio = $user->portfolios()->firstOrFail();
        $watchlist = Watchlist::factory()->create(['user_id' => $user->id]);
        $symbol = Symbol::factory()->create(['symbol' => 'EURUSD', 'type' => 'forex']);

        WatchlistItem::factory()->create([
            'watchlist_id' => $watchlist->id,
            'symbol_id' => $symbol->id,
        ]);

        $this->createSpec($portfolio, 'EURUSD', [
            'last_synced_at' => now()->subDays(45),
        ]);

        $response = $this->actingAs($user)->get(route('watchlists.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Market/Watchlist/Index')
            ->where('watchlists.data.0.items.0.broker_spec_status', 'stale')
            ->where('watchlists.data.0.items.0.broker_spec_match', 'exact_portfolio')
        );
    }

    public function test_user_can_create_watchlist(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('watchlists.store'), [
                'name' => 'Custom Watchlist',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('watchlists', [
            'user_id' => $user->id,
            'name' => 'Custom Watchlist',
        ]);
    }

    public function test_user_can_move_watchlist_item(): void
    {
        $user = User::factory()->create();
        $wl1 = Watchlist::factory()->create(['user_id' => $user->id]);
        $wl2 = Watchlist::factory()->create(['user_id' => $user->id]);
        $symbol = Symbol::factory()->create();
        $item = WatchlistItem::factory()->create([
            'watchlist_id' => $wl1->id,
            'symbol_id' => $symbol->id,
        ]);

        $response = $this->actingAs($user)
            ->post(route('watchlists.items.move', [$wl1->id, $item->id]), [
                'target_watchlist_id' => $wl2->id,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('watchlist_items', [
            'id' => $item->id,
            'watchlist_id' => $wl2->id,
        ]);
    }

    public function test_user_cannot_move_item_to_others_watchlist(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $wl1 = Watchlist::factory()->create(['user_id' => $user->id]);
        $wlOther = Watchlist::factory()->create(['user_id' => $otherUser->id]);
        $symbol = Symbol::factory()->create();
        $item = WatchlistItem::factory()->create([
            'watchlist_id' => $wl1->id,
            'symbol_id' => $symbol->id,
        ]);

        $response = $this->actingAs($user)
            ->post(route('watchlists.items.move', [$wl1->id, $item->id]), [
                'target_watchlist_id' => $wlOther->id,
            ]);

        $response->assertSessionHasErrors('target_watchlist_id');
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
