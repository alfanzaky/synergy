<?php

namespace Tests\Feature;

use App\Enums\TradeStatus;
use App\Events\TradeUpdated;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TradeFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([TradeUpdated::class]);
    }

    public function test_live_trades_filter_by_symbol(): void
    {
        $user = User::factory()->create();
        $portfolio = $this->defaultPortfolioFor($user, [
            'name' => 'Primary',
        ]);

        $this->createOpenTrade($user, $portfolio, [
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'opened_at' => Carbon::parse('2026-05-14 09:00:00'),
        ]);

        $this->createOpenTrade($user, $portfolio, [
            'symbol' => 'XAUUSD',
            'type' => 'sell',
            'opened_at' => Carbon::parse('2026-05-14 08:00:00'),
        ]);

        $response = $this->actingAs($user)->get(route('trades.index', [
            'symbol' => 'EUR',
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Trade/LiveTrade')
            ->where('filters.symbol', 'EUR')
            ->has('trades.data', 1)
            ->where('trades.data.0.symbol', 'EURUSD')
            ->where('trades.data.0.type', 'buy')
        );
    }

    public function test_live_trades_filter_by_type(): void
    {
        $user = User::factory()->create();
        $portfolio = $this->defaultPortfolioFor($user);

        $this->createOpenTrade($user, $portfolio, [
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'opened_at' => Carbon::parse('2026-05-14 10:00:00'),
        ]);

        $this->createOpenTrade($user, $portfolio, [
            'symbol' => 'GBPUSD',
            'type' => 'sell',
            'opened_at' => Carbon::parse('2026-05-14 09:00:00'),
        ]);

        $response = $this->actingAs($user)->get(route('trades.index', [
            'type' => 'buy',
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Trade/LiveTrade')
            ->where('filters.type', 'buy')
            ->has('trades.data', 1)
            ->where('trades.data.0.symbol', 'EURUSD')
            ->where('trades.data.0.type', 'buy')
        );
    }

    public function test_finished_trades_filter_by_symbol(): void
    {
        $user = User::factory()->create();
        $portfolio = $this->defaultPortfolioFor($user);

        $this->createClosedTrade($user, $portfolio, [
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'closed_at' => Carbon::parse('2026-05-16 12:00:00'),
        ]);

        $this->createClosedTrade($user, $portfolio, [
            'symbol' => 'EURUSD',
            'type' => 'sell',
            'closed_at' => Carbon::parse('2026-05-15 12:00:00'),
        ]);

        $response = $this->actingAs($user)->get(route('trades.history', [
            'symbol' => 'XAU',
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Trade/FinishedTrade')
            ->where('filters.symbol', 'XAU')
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('trades.data', 1)
                ->where('trades.data.0.symbol', 'XAUUSD')
                ->where('trades.data.0.type', 'buy')
            )
        );
    }

    public function test_finished_trades_filter_by_type(): void
    {
        $user = User::factory()->create();
        $portfolio = $this->defaultPortfolioFor($user);

        $this->createClosedTrade($user, $portfolio, [
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'closed_at' => Carbon::parse('2026-05-16 12:00:00'),
        ]);

        $this->createClosedTrade($user, $portfolio, [
            'symbol' => 'EURUSD',
            'type' => 'sell',
            'closed_at' => Carbon::parse('2026-05-15 12:00:00'),
        ]);

        $response = $this->actingAs($user)->get(route('trades.history', [
            'type' => 'sell',
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Trade/FinishedTrade')
            ->where('filters.type', 'sell')
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('trades.data', 1)
                ->where('trades.data.0.symbol', 'EURUSD')
                ->where('trades.data.0.type', 'sell')
            )
        );
    }

    public function test_finished_trades_filter_by_start_and_end_date(): void
    {
        $user = User::factory()->create();
        $portfolio = $this->defaultPortfolioFor($user);

        $this->createClosedTrade($user, $portfolio, [
            'symbol' => 'USDJPY',
            'type' => 'buy',
            'closed_at' => Carbon::parse('2026-05-10 12:00:00'),
        ]);

        $this->createClosedTrade($user, $portfolio, [
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'closed_at' => Carbon::parse('2026-05-15 12:00:00'),
        ]);

        $this->createClosedTrade($user, $portfolio, [
            'symbol' => 'EURUSD',
            'type' => 'sell',
            'closed_at' => Carbon::parse('2026-05-18 12:00:00'),
        ]);

        $response = $this->actingAs($user)->get(route('trades.history', [
            'start_date' => '2026-05-12',
            'end_date' => '2026-05-16',
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Trade/FinishedTrade')
            ->where('filters.start_date', '2026-05-12')
            ->where('filters.end_date', '2026-05-16')
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('trades.data', 1)
                ->where('trades.data.0.symbol', 'XAUUSD')
            )
        );
    }

    public function test_user_cannot_see_another_users_trades_through_filters(): void
    {
        $user = User::factory()->create();
        $portfolio = $this->defaultPortfolioFor($user);

        $otherUser = User::factory()->create();
        $otherPortfolio = $this->defaultPortfolioFor($otherUser);

        $this->createOpenTrade($user, $portfolio, [
            'symbol' => 'BTCUSD',
            'type' => 'buy',
            'opened_at' => Carbon::parse('2026-05-14 10:00:00'),
        ]);

        $this->createOpenTrade($otherUser, $otherPortfolio, [
            'symbol' => 'BTCUSD',
            'type' => 'buy',
            'opened_at' => Carbon::parse('2026-05-14 09:00:00'),
        ]);

        $this->createClosedTrade($user, $portfolio, [
            'symbol' => 'BTCUSD',
            'type' => 'sell',
            'closed_at' => Carbon::parse('2026-05-16 12:00:00'),
        ]);

        $this->createClosedTrade($otherUser, $otherPortfolio, [
            'symbol' => 'BTCUSD',
            'type' => 'sell',
            'closed_at' => Carbon::parse('2026-05-16 11:00:00'),
        ]);

        $liveResponse = $this->actingAs($user)->get(route('trades.index', [
            'symbol' => 'BTC',
        ]));

        $liveResponse->assertOk();
        $liveResponse->assertInertia(fn (Assert $page) => $page
            ->component('Trade/LiveTrade')
            ->where('filters.symbol', 'BTC')
            ->has('trades.data', 1)
            ->where('trades.data.0.user_id', $user->id)
            ->where('trades.data.0.symbol', 'BTCUSD')
        );

        $historyResponse = $this->actingAs($user)->get(route('trades.history', [
            'symbol' => 'BTC',
        ]));

        $historyResponse->assertOk();
        $historyResponse->assertInertia(fn (Assert $page) => $page
            ->component('Trade/FinishedTrade')
            ->where('filters.symbol', 'BTC')
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('trades.data', 1)
                ->where('trades.data.0.user_id', $user->id)
                ->where('trades.data.0.symbol', 'BTCUSD')
                ->where('trades.data.0.type', 'sell')
            )
        );
    }

    private function createOpenTrade(User $user, Portfolio $portfolio, array $overrides = []): Trade
    {
        return Trade::create(array_merge([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'volume' => 1.0,
            'entry_price' => 1.1000,
            'status' => TradeStatus::OPEN,
            'opened_at' => Carbon::parse('2026-05-14 09:00:00'),
            'notes' => 'Open trade for filter test.',
        ], $overrides));
    }

    private function defaultPortfolioFor(User $user, array $attributes = []): Portfolio
    {
        $portfolio = $user->portfolios()
            ->where('is_default', true)
            ->first();

        if (! $portfolio) {
            $portfolio = Portfolio::factory()->asDefault()->create([
                'user_id' => $user->id,
            ]);
        }

        if ($attributes !== []) {
            $portfolio->update($attributes);
        }

        return $portfolio->fresh();
    }

    private function createClosedTrade(User $user, Portfolio $portfolio, array $overrides = []): Trade
    {
        $closedAt = $overrides['closed_at'] ?? Carbon::parse('2026-05-15 12:00:00');
        $openedAt = $overrides['opened_at'] ?? Carbon::parse($closedAt)->subHours(4);

        return Trade::create(array_merge([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'volume' => 1.0,
            'entry_price' => 1.1000,
            'exit_price' => 1.1250,
            'status' => TradeStatus::CLOSED,
            'opened_at' => $openedAt,
            'closed_at' => $closedAt,
            'notes' => 'Closed trade for filter test.',
        ], $overrides));
    }
}
