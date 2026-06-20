<?php

namespace Tests\Unit;

use App\Models\JournalEntry;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use App\Services\MistakeAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MistakeAnalyticsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_aggregates_mistakes_by_frequency_cost_symbol_session_and_discipline(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->create(['user_id' => $user->id]);
        $goldLoss = $this->trade($user, $portfolio, 'XAUUSD', -300);
        $euroLoss = $this->trade($user, $portfolio, 'EURUSD', -100);
        $goldWin = $this->trade($user, $portfolio, 'XAUUSD', 200);

        $this->journal($user, $goldLoss, ['FOMO', 'Moved SL'], 'London', 3);
        $this->journal($user, $euroLoss, ['FOMO'], 'New York', 5);
        $this->journal($user, $goldWin, ['No Mistake'], 'London', 9);

        $summary = app(MistakeAnalyticsService::class)->summarize($user->id);

        $this->assertSame('FOMO', $summary['most_frequent']['tag']);
        $this->assertSame(2, $summary['most_frequent']['count']);
        $this->assertSame('FOMO', $summary['most_expensive']['tag']);
        $this->assertSame(-400.0, $summary['most_expensive']['pnl']);
        $this->assertSame('XAUUSD', $summary['by_symbol'][0]['symbol']);
        $this->assertSame('London', $summary['by_session'][0]['session']);
        $this->assertNotEmpty($summary['discipline_vs_pnl']);
    }

    private function trade(User $user, Portfolio $portfolio, string $symbol, float $pnl): Trade
    {
        return Trade::create([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'external_id' => uniqid('fixture_', true),
            'symbol' => $symbol,
            'type' => 'buy',
            'volume' => 1,
            'entry_price' => 100,
            'exit_price' => 101,
            'status' => 'closed',
            'profit_loss' => $pnl,
            'opened_at' => now()->subHour(),
            'closed_at' => now(),
        ]);
    }

    private function journal(User $user, Trade $trade, array $mistakes, string $session, int $discipline): void
    {
        JournalEntry::create([
            'user_id' => $user->id,
            'trade_id' => $trade->id,
            'entry_date' => now(),
            'title' => "{$trade->symbol} review",
            'content' => 'Review',
            'type' => 'trade_review',
            'mistake_tags' => $mistakes,
            'session' => $session,
            'discipline_score' => $discipline,
        ]);
    }
}
