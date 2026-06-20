<?php

namespace Tests\Feature;

use App\Events\TradeUpdated;
use App\Models\Portfolio;
use App\Models\SymbolSpec;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TradeCreationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_trade_create_route_returns_a_valid_inertia_page(): void
    {
        $user = User::factory()->create();
        $portfolio = $user->portfolios()->firstOrFail();

        $response = $this->actingAs($user)->get(route('trades.create'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Trade/Create')
            ->has('portfolios', 1)
            ->where('portfolios.0.id', $portfolio->id)
            ->where('portfolios.0.name', $portfolio->name)
        );
    }

    public function test_post_trades_with_valid_manual_open_trade_data_succeeds(): void
    {
        Event::fake([TradeUpdated::class]);

        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create([
            'user_id' => $user->id,
            'balance' => 1000.00,
        ]);

        $response = $this->actingAs($user)->post(route('trades.store'), [
            'portfolio_id' => $portfolio->id,
            'status' => 'open',
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'volume' => 0.50,
            'entry_price' => 2350.25,
            'opened_at' => '2026-05-15 09:30:00',
            'notes' => 'Canonical manual trade payload.',
        ]);

        $response->assertRedirect(route('trades.index'));

        $this->assertDatabaseHas('trades', [
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'status' => 'open',
            'exit_price' => null,
            'profit_loss' => null,
            'closed_at' => null,
            'notes' => 'Canonical manual trade payload.',
        ]);

        $portfolio->refresh();
        $this->assertEquals(1000.00, (float) $portfolio->balance);
    }

    public function test_post_trades_with_valid_manual_closed_trade_data_succeeds(): void
    {
        Event::fake([TradeUpdated::class]);

        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create([
            'user_id' => $user->id,
            'balance' => 1000.00,
        ]);
        $spec = $this->createXauusdSpec();

        $response = $this->actingAs($user)->post(route('trades.store'), [
            'portfolio_id' => $portfolio->id,
            'status' => 'closed',
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'volume' => 0.50,
            'entry_price' => 2350.00,
            'exit_price' => 2360.00,
            'opened_at' => '2026-05-15 09:30:00',
            'closed_at' => '2026-05-15 10:00:00',
            'notes' => 'Canonical manual trade payload.',
        ]);

        $response->assertRedirect(route('trades.history'));

        $trade = Trade::query()->where('user_id', $user->id)->where('symbol', 'XAUUSD')->firstOrFail();

        $this->assertDatabaseHas('trades', [
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'status' => 'closed',
            'exit_price' => 2360.00,
            'profit_loss' => 500.00,
            'calculated_profit_loss' => 500.00,
            'pnl_calculation_method' => 'default_estimate',
            'symbol_spec_id' => $spec->id,
            'notes' => 'Canonical manual trade payload.',
        ]);
        $this->assertNotNull($trade->symbol_spec_id);
        $this->assertEquals(500.00, (float) $trade->calculated_profit_loss);

        $portfolio->refresh();
        $this->assertEquals(1500.00, (float) $portfolio->balance);
    }

    public function test_post_trades_fails_without_fallback_estimate_when_no_spec_exists(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create([
            'user_id' => $user->id,
            'balance' => 1000.00,
        ]);

        $response = $this->actingAs($user)->post(route('trades.store'), [
            'portfolio_id' => $portfolio->id,
            'status' => 'closed',
            'symbol' => 'UNKNOWN_SYMBOL',
            'type' => 'buy',
            'volume' => 0.50,
            'entry_price' => 2350.00,
            'exit_price' => 2360.00,
        ]);

        $response->assertSessionHasErrors(['symbol']);
        $this->assertDatabaseCount('trades', 0);
    }

    public function test_closed_trade_without_spec_but_with_fallback_estimate_succeeds(): void
    {
        Event::fake([TradeUpdated::class]);

        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create([
            'user_id' => $user->id,
            'balance' => 1000.00,
        ]);

        $response = $this->actingAs($user)->post(route('trades.store'), [
            'portfolio_id' => $portfolio->id,
            'status' => 'closed',
            'symbol' => 'UNKNOWN_SYMBOL',
            'type' => 'buy',
            'volume' => 0.50,
            'entry_price' => 2350.00,
            'exit_price' => 2360.00,
            'use_fallback_estimate' => true,
        ]);

        $response->assertRedirect(route('trades.history'));

        $this->assertDatabaseHas('trades', [
            'portfolio_id' => $portfolio->id,
            'symbol' => 'UNKNOWN_SYMBOL',
            'profit_loss' => 5.00,
            'pnl_calculation_method' => 'fallback',
            'symbol_spec_id' => null,
        ]);
    }

    public function test_override_accepts_negative_pnl_correctly(): void
    {
        Event::fake([TradeUpdated::class]);

        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create([
            'user_id' => $user->id,
            'balance' => 1000.00,
        ]);
        $this->createXauusdSpec();

        $response = $this->actingAs($user)->post(route('trades.store'), [
            'portfolio_id' => $portfolio->id,
            'status' => 'closed',
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'volume' => 0.50,
            'entry_price' => 2350.00,
            'exit_price' => 2360.00,
            'pnl_overridden' => true,
            'profit_loss_override' => -150.50,
            'pnl_override_reason' => 'Broker correction',
        ]);

        $response->assertRedirect(route('trades.history'));

        $this->assertDatabaseHas('trades', [
            'portfolio_id' => $portfolio->id,
            'symbol' => 'XAUUSD',
            'profit_loss' => -150.50,
            'calculated_profit_loss' => 500.00,
            'pnl_overridden' => true,
            'profit_loss_override' => -150.50,
            'pnl_override_reason' => 'Broker correction',
        ]);

        $portfolio->refresh();
        $this->assertEquals(849.50, (float) $portfolio->balance);
    }

    public function test_close_trade_uses_spec_pnl(): void
    {
        Event::fake([TradeUpdated::class]);

        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create([
            'user_id' => $user->id,
            'balance' => 1000.00,
        ]);
        $spec = $this->createXauusdSpec();
        $trade = $this->createOpenTrade($user, $portfolio);

        $response = $this->actingAs($user)->post(route('trades.close', $trade), [
            'exit_price' => 2360.00,
            'closed_at' => '2026-05-15 10:00:00',
        ]);

        $response->assertRedirect(route('trades.history'));

        $trade->refresh();
        $this->assertTrue($trade->isClosed());
        $this->assertEquals(500.00, (float) $trade->profit_loss);
        $this->assertEquals(500.00, (float) $trade->calculated_profit_loss);
        $this->assertSame('default_estimate', $trade->pnl_calculation_method);
        $this->assertSame($spec->id, $trade->symbol_spec_id);

        $portfolio->refresh();
        $this->assertEquals(1500.00, (float) $portfolio->balance);
    }

    public function test_close_trade_rejects_closed_at_before_opened_at(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create([
            'user_id' => $user->id,
            'balance' => 1000.00,
        ]);
        $this->createXauusdSpec();
        $trade = $this->createOpenTrade($user, $portfolio);

        $response = $this->actingAs($user)->post(route('trades.close', $trade), [
            'exit_price' => 2360.00,
            'closed_at' => '2026-05-15 09:00:00',
        ]);

        $response->assertSessionHasErrors(['closed_at']);

        $trade->refresh();
        $this->assertTrue($trade->isOpen());

        $portfolio->refresh();
        $this->assertEquals(1000.00, (float) $portfolio->balance);
    }

    public function test_post_trades_with_closed_status_requires_exit_price(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)
            ->from(route('trades.create'))
            ->post(route('trades.store'), [
                'portfolio_id' => $portfolio->id,
                'status' => 'closed',
                'symbol' => 'XAUUSD',
                'type' => 'buy',
                'volume' => 0.50,
                'entry_price' => 2350.00,
            ]);

        $response->assertSessionHasErrors(['exit_price']);
        $this->assertDatabaseCount('trades', 0);
    }

    public function test_post_trades_with_invalid_legacy_modal_payload_fails_validation(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)
            ->from(route('trades.create'))
            ->post(route('trades.store'), [
                'portfolio_id' => $portfolio->id,
                'symbol' => 'XAUUSD',
                'side' => 'buy',
                'fee' => '4.50',
            ]);

        $response->assertSessionHasErrors(['type', 'volume', 'entry_price', 'exit_price']);

        $this->assertDatabaseCount('trades', 0);
    }

    public function test_post_trades_still_rejects_another_users_portfolio_id(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherPortfolio = Portfolio::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->actingAs($user)
            ->from(route('trades.create'))
            ->post(route('trades.store'), [
                'portfolio_id' => $otherPortfolio->id,
                'symbol' => 'EURUSD',
                'type' => 'sell',
                'volume' => 1.00,
                'entry_price' => 1.1050,
            ]);

        $response->assertSessionHasErrors(['portfolio_id']);

        $this->assertDatabaseCount('trades', 0);
    }

    private function createXauusdSpec(array $overrides = []): SymbolSpec
    {
        return SymbolSpec::create(array_merge([
            'portfolio_id' => null,
            'portfolio_scope' => 0,
            'symbol_original' => 'XAUUSD',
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

    private function createOpenTrade(User $user, Portfolio $portfolio): Trade
    {
        return Trade::create([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'volume' => 0.50,
            'entry_price' => 2350.00,
            'exit_price' => null,
            'status' => 'open',
            'profit_loss' => null,
            'opened_at' => '2026-05-15 09:30:00',
            'closed_at' => null,
        ]);
    }
}
