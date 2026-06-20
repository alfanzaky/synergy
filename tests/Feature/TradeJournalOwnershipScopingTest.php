<?php

namespace Tests\Feature;

use App\Events\TradeUpdated;
use App\Models\JournalEntry;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class TradeJournalOwnershipScopingTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_a_trade_using_their_own_portfolio_id(): void
    {
        Event::fake([TradeUpdated::class]);

        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->post(route('trades.store'), [
            'portfolio_id' => $portfolio->id,
            'status' => 'open',
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'volume' => 1.25,
            'entry_price' => 1.0845,
            'notes' => 'Ownership-scoped trade',
        ]);

        $response->assertRedirect(route('trades.index'));

        $this->assertDatabaseHas('trades', [
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'status' => 'open',
        ]);
    }

    public function test_user_cannot_create_a_trade_using_another_users_portfolio_id(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherPortfolio = Portfolio::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->actingAs($user)
            ->from(route('trades.create'))
            ->post(route('trades.store'), [
                'portfolio_id' => $otherPortfolio->id,
                'status' => 'open',
                'symbol' => 'EURUSD',
                'type' => 'buy',
                'volume' => 1.25,
                'entry_price' => 1.0845,
            ]);

        $response->assertSessionHasErrors(['portfolio_id']);

        $this->assertDatabaseMissing('trades', [
            'user_id' => $user->id,
            'portfolio_id' => $otherPortfolio->id,
            'symbol' => 'EURUSD',
        ]);
    }

    public function test_user_can_create_a_journal_linked_to_their_own_trade(): void
    {
        Event::fake([TradeUpdated::class]);

        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $trade = $this->createTrade($user, $portfolio);

        $response = $this->actingAs($user)->post(route('journal.store'), [
            'trade_id' => $trade->id,
            'entry_date' => '2026-05-15',
            'title' => 'Journal entry',
            'content' => 'Linked to my own trade.',
        ]);

        $response->assertRedirect(route('journal.index'));

        $this->assertDatabaseHas('journal_entries', [
            'user_id' => $user->id,
            'trade_id' => $trade->id,
            'title' => 'Journal entry',
        ]);
    }

    public function test_user_cannot_create_a_journal_linked_to_another_users_trade(): void
    {
        Event::fake([TradeUpdated::class]);

        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherPortfolio = Portfolio::factory()->create(['user_id' => $otherUser->id]);
        $otherTrade = $this->createTrade($otherUser, $otherPortfolio);

        $response = $this->actingAs($user)
            ->from(route('journal.create'))
            ->post(route('journal.store'), [
                'trade_id' => $otherTrade->id,
                'entry_date' => '2026-05-15',
                'title' => 'Blocked journal entry',
                'content' => 'This should not link to another user trade.',
            ]);

        $response->assertSessionHasErrors(['trade_id']);

        $this->assertDatabaseMissing('journal_entries', [
            'user_id' => $user->id,
            'trade_id' => $otherTrade->id,
            'title' => 'Blocked journal entry',
        ]);
    }

    public function test_user_cannot_update_a_journal_to_link_it_to_another_users_trade(): void
    {
        Event::fake([TradeUpdated::class]);

        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $otherPortfolio = Portfolio::factory()->create(['user_id' => $otherUser->id]);

        $ownTrade = $this->createTrade($user, $portfolio);
        $otherTrade = $this->createTrade($otherUser, $otherPortfolio);

        $journal = JournalEntry::create([
            'user_id' => $user->id,
            'trade_id' => $ownTrade->id,
            'entry_date' => '2026-05-15',
            'title' => 'Existing entry',
            'content' => 'Original content.',
        ]);

        $response = $this->actingAs($user)
            ->from(route('journal.edit', $journal))
            ->put(route('journal.update', $journal), [
                'trade_id' => $otherTrade->id,
            ]);

        $response->assertSessionHasErrors(['trade_id']);

        $this->assertSame($ownTrade->id, $journal->fresh()->trade_id);
    }

    private function createTrade(User $user, Portfolio $portfolio): Trade
    {
        return Trade::create([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'volume' => 1.00,
            'entry_price' => 1.1000,
            'status' => 'open',
            'opened_at' => now(),
            'notes' => 'Trade fixture',
        ]);
    }
}
