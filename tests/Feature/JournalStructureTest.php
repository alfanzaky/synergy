<?php

namespace Tests\Feature;

use App\Models\JournalEntry;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class JournalStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_scoping_trade_id_to_authenticated_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $userPortfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $otherPortfolio = Portfolio::factory()->create(['user_id' => $otherUser->id]);

        $ownTrade = Trade::create([
            'user_id' => $user->id,
            'portfolio_id' => $userPortfolio->id,
            'symbol' => 'EURUSD',
            'type' => 'buy',
            'volume' => 1.00,
            'entry_price' => 1.1000,
            'status' => 'open',
            'opened_at' => now(),
            'notes' => 'Own Trade',
        ]);

        $otherTrade = Trade::create([
            'user_id' => $otherUser->id,
            'portfolio_id' => $otherPortfolio->id,
            'symbol' => 'GBPUSD',
            'type' => 'buy',
            'volume' => 1.00,
            'entry_price' => 1.2500,
            'status' => 'open',
            'opened_at' => now(),
            'notes' => 'Other Trade',
        ]);

        // Attempting to store journal entry linking to someone else's trade should fail
        $response = $this->actingAs($user)->post(route('journal.store'), [
            'type' => 'trade_review',
            'trade_id' => $otherTrade->id,
            'entry_date' => '2026-05-30',
            'title' => 'Invalid trade link',
            'content' => 'Content here',
        ]);

        $response->assertSessionHasErrors(['trade_id']);
        $this->assertDatabaseMissing('journal_entries', [
            'title' => 'Invalid trade link',
        ]);

        // Linking to own trade should succeed
        $response2 = $this->actingAs($user)->post(route('journal.store'), [
            'type' => 'trade_review',
            'trade_id' => $ownTrade->id,
            'entry_date' => '2026-05-30',
            'title' => 'Valid trade link',
            'content' => 'Content here',
        ]);

        $response2->assertRedirect(route('journal.index'));
        $this->assertDatabaseHas('journal_entries', [
            'title' => 'Valid trade link',
            'trade_id' => $ownTrade->id,
        ]);
    }

    public function test_journal_type_validation_and_defaulting(): void
    {
        $user = User::factory()->create();

        // Invalid type rejected
        $response = $this->actingAs($user)->post(route('journal.store'), [
            'type' => 'invalid_type',
            'entry_date' => '2026-05-30',
            'title' => 'Invalid type journal',
            'content' => 'Content',
        ]);

        $response->assertSessionHasErrors(['type']);

        // Defaulting to trade_review if type is omitted/missing
        $response2 = $this->actingAs($user)->post(route('journal.store'), [
            'entry_date' => '2026-05-30',
            'title' => 'Default type journal',
            'content' => 'Content',
        ]);

        $response2->assertRedirect(route('journal.index'));
        $this->assertDatabaseHas('journal_entries', [
            'title' => 'Default type journal',
            'type' => 'trade_review',
        ]);
    }

    public function test_view_mistakes_excludes_empty_and_null_mistake_tags(): void
    {
        $user = User::factory()->create();

        // Entry with null mistake_tags
        JournalEntry::create([
            'user_id' => $user->id,
            'entry_date' => '2026-05-30',
            'title' => 'Null mistakes',
            'content' => 'Content',
            'type' => 'trade_review',
            'mistake_tags' => null,
        ]);

        // Entry with empty mistake_tags array
        JournalEntry::create([
            'user_id' => $user->id,
            'entry_date' => '2026-05-30',
            'title' => 'Empty mistakes array',
            'content' => 'Content',
            'type' => 'trade_review',
            'mistake_tags' => [],
        ]);

        // Entry with actual mistakes
        JournalEntry::create([
            'user_id' => $user->id,
            'entry_date' => '2026-05-30',
            'title' => 'Has mistakes',
            'content' => 'Content',
            'type' => 'trade_review',
            'mistake_tags' => ['FOMO', 'Overtrading'],
        ]);

        // Get index with view=mistakes
        $response = $this->actingAs($user)->get(route('journal.index', ['view' => 'mistakes']));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Index')
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('entries.data', 1)
                ->where('entries.data.0.title', 'Has mistakes')
            )
        );
    }

    public function test_index_filters_by_other_views(): void
    {
        $user = User::factory()->create();

        JournalEntry::create([
            'user_id' => $user->id,
            'entry_date' => '2026-05-28',
            'title' => 'Trade Review Entry',
            'content' => 'Content',
            'type' => 'trade_review',
        ]);

        JournalEntry::create([
            'user_id' => $user->id,
            'entry_date' => '2026-05-29',
            'title' => 'Daily Note Entry',
            'content' => 'Content',
            'type' => 'daily_note',
        ]);

        JournalEntry::create([
            'user_id' => $user->id,
            'entry_date' => '2026-05-30',
            'title' => 'Free Note Entry',
            'content' => 'Content',
            'type' => 'free_note',
        ]);

        // Filter trade_reviews
        $response = $this->actingAs($user)->get(route('journal.index', ['view' => 'trade_reviews']));
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Index')
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('entries.data', 1)
                ->where('entries.data.0.title', 'Trade Review Entry')
            )
        );

        // Filter daily_notes
        $response2 = $this->actingAs($user)->get(route('journal.index', ['view' => 'daily_notes']));
        $response2->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Index')
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('entries.data', 1)
                ->where('entries.data.0.title', 'Daily Note Entry')
            )
        );

        // Filter free_notes
        $response3 = $this->actingAs($user)->get(route('journal.index', ['view' => 'free_notes']));
        $response3->assertInertia(fn (Assert $page) => $page
            ->component('Journal/Index')
            ->loadDeferredProps('default', fn (Assert $page) => $page
                ->has('entries.data', 1)
                ->where('entries.data.0.title', 'Free Note Entry')
            )
        );
    }
}
