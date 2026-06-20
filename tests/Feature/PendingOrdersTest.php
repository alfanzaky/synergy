<?php

namespace Tests\Feature;

use App\Models\PendingOrder;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PendingOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_trades_page_contains_pending_orders_list(): void
    {
        $user = User::factory()->create();
        $portfolio = $user->portfolios()->where('is_default', true)->firstOrFail();

        // Create pending orders for active portfolio
        $order1 = PendingOrder::create([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'ticket' => '12345',
            'symbol' => 'EURUSD',
            'type' => 'buy_limit',
            'volume' => 1.5,
            'price_order' => 1.08500,
            'price_current' => 1.09000,
            'sl' => 1.08000,
            'tp' => 1.10000,
            'placed_at' => now(),
        ]);

        $order2 = PendingOrder::create([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'ticket' => '67890',
            'symbol' => 'GBPUSD',
            'type' => 'sell_stop',
            'volume' => 0.5,
            'price_order' => 1.25000,
            'price_current' => 1.25500,
            'sl' => 1.26000,
            'tp' => 1.23000,
            'placed_at' => now()->subMinutes(10),
        ]);

        $response = $this->actingAs($user)->get(route('trades.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Trade/LiveTrade')
            ->has('pendingOrders.data', 2)
            ->where('pendingOrders.data.0.ticket', '12345')
            ->where('pendingOrders.data.0.type', 'buy_limit')
            ->where('pendingOrders.data.0.volume', 1.5)
            ->where('pendingOrders.data.1.ticket', '67890')
            ->where('pendingOrders.data.1.type', 'sell_stop')
            ->where('pendingOrders.data.1.volume', 0.5)
        );
    }

    public function test_pending_orders_portfolio_scoping(): void
    {
        $user = User::factory()->create();
        $activePortfolio = $user->portfolios()->where('is_default', true)->firstOrFail();
        
        // Disable UserObserver for other portfolios, or just create non-default
        $otherPortfolio = Portfolio::factory()->create(['user_id' => $user->id, 'is_default' => false]);

        // Active portfolio order
        PendingOrder::create([
            'user_id' => $user->id,
            'portfolio_id' => $activePortfolio->id,
            'ticket' => '10001',
            'symbol' => 'XAUUSD',
            'type' => 'buy_stop',
            'volume' => 2.0,
            'price_order' => 2350.00,
            'price_current' => 2340.00,
            'placed_at' => now(),
        ]);

        // Other portfolio order (should not be returned)
        PendingOrder::create([
            'user_id' => $user->id,
            'portfolio_id' => $otherPortfolio->id,
            'ticket' => '20002',
            'symbol' => 'BTCUSD',
            'type' => 'sell_limit',
            'volume' => 0.1,
            'price_order' => 67000.00,
            'price_current' => 66000.00,
            'placed_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('trades.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Trade/LiveTrade')
            ->has('pendingOrders.data', 1)
            ->where('pendingOrders.data.0.ticket', '10001')
            ->where('pendingOrders.data.0.symbol', 'XAUUSD')
        );
    }

    public function test_pending_orders_empty_state(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('trades.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Trade/LiveTrade')
            ->has('pendingOrders.data', 0)
        );
    }
}
