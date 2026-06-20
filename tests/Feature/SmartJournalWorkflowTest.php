<?php

namespace Tests\Feature;

use App\Models\BalanceLedgerEntry;
use App\Models\JournalEntry;
use App\Models\Mt5RawEvent;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SmartJournalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_finished_trades_marks_pending_and_reviewed_trades(): void
    {
        $user = User::factory()->create();
        $user->portfolios()->update(['is_default' => false]);
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id, 'is_default' => true]);
        $pendingTrade = $this->closedTrade($user, $portfolio, ['symbol' => 'XAUUSD']);
        $reviewedTrade = $this->closedTrade($user, $portfolio, ['symbol' => 'EURUSD']);

        JournalEntry::create([
            'user_id' => $user->id,
            'trade_id' => $reviewedTrade->id,
            'entry_date' => now(),
            'title' => 'EURUSD Review',
            'content' => 'Reviewed.',
            'type' => 'trade_review',
        ]);

        $response = $this->actingAs($user)->get(route('trades.history'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Trade/FinishedTrade')
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('trades.data', 2)
                ->where('trades.data.0.id', $reviewedTrade->id)
                ->where('trades.data.0.reviewed', true)
                ->where('trades.data.0.needs_review', false)
                ->where('trades.data.1.id', $pendingTrade->id)
                ->where('trades.data.1.reviewed', false)
                ->where('trades.data.1.needs_review', true)
            )
        );
    }

    public function test_daily_review_creation_stores_structured_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('journal.store'), [
            'type' => 'daily_note',
            'entry_date' => '2026-06-13',
            'title' => 'Daily Review',
            'content' => 'Structured trading day review.',
            'session' => 'London',
            'market_condition' => 'Trending',
            'market_bias' => 'Bullish',
            'trading_plan' => 'Only take pullbacks at planned levels.',
            'emotion' => 'Focused',
            'mistake_tags' => ['Entered Early'],
            'discipline_score' => 8,
            'followed_plan' => true,
            'lesson' => 'Wait for confirmation.',
            'tomorrow_focus' => 'Reduce entry speed.',
        ]);

        $response->assertRedirect(route('journal.index'));
        $this->assertDatabaseHas('journal_entries', [
            'user_id' => $user->id,
            'type' => 'daily_note',
            'market_bias' => 'Bullish',
            'trading_plan' => 'Only take pullbacks at planned levels.',
            'discipline_score' => 8,
        ]);
    }

    public function test_balance_ledger_is_scoped_to_authenticated_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $otherPortfolio = Portfolio::factory()->create(['user_id' => $other->id]);

        BalanceLedgerEntry::create([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'delta' => 500,
            'balance_before' => 1000,
            'balance_after' => 1500,
            'source' => 'manual',
            'occurred_at' => now(),
        ]);
        BalanceLedgerEntry::create([
            'user_id' => $other->id,
            'portfolio_id' => $otherPortfolio->id,
            'delta' => -999,
            'balance_before' => 1000,
            'balance_after' => 1,
            'source' => 'manual',
            'occurred_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('balance-ledger.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('BalanceLedger/Index')
            ->has('entries.data', 1)
            ->where('entries.data.0.portfolio_id', $portfolio->id)
            ->where('entries.data.0.delta', 500)
        );
    }

    public function test_mt5_diagnostics_is_scoped_to_owned_portfolio(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $portfolio = Portfolio::factory()->create([
            'user_id' => $user->id,
            'connection_status' => 'connected',
            'webhook_token' => 'owned-token-1234567890',
            'meta_api_account_id' => '12345',
        ]);
        $otherPortfolio = Portfolio::factory()->create(['user_id' => $other->id]);

        Mt5RawEvent::create([
            'portfolio_id' => $portfolio->id,
            'broker_sequence' => 10,
            'event_type' => 'sync',
            'payload' => ['account' => ['login' => '12345']],
            'broker_timestamp_ms' => 1000,
            'processed_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('sync.diagnostics', ['portfolio_id' => $portfolio->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sync/Diagnostics')
                ->where('portfolio.id', $portfolio->id)
                ->where('diagnostics.account.status', 'matched')
                ->where('diagnostics.token.configured', true)
            );

        $this->actingAs($user)
            ->get(route('sync.diagnostics', ['portfolio_id' => $otherPortfolio->id]))
            ->assertNotFound();
    }

    private function closedTrade(User $user, Portfolio $portfolio, array $overrides = []): Trade
    {
        return Trade::create(array_merge([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'XAUUSD',
            'type' => 'buy',
            'volume' => 0.5,
            'entry_price' => 2350,
            'exit_price' => 2360,
            'status' => 'closed',
            'profit_loss' => 500,
            'opened_at' => now()->subHours(2),
            'closed_at' => now(),
        ], $overrides));
    }
}
