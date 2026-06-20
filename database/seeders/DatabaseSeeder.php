<?php

namespace Database\Seeders;

use App\Models\JournalEntry;
use App\Models\Portfolio;
use App\Models\Trade;
use App\Models\User;
use App\Models\Watchlist;
use App\Models\WatchlistItem;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create Free Tier User
        $freeUser = User::factory()->create([
            'name' => 'Free User',
            'email' => 'free@ultrader.test',
            'password' => Hash::make('password'),
            'tier' => 'free',
        ]);

        // Create default portfolio manually (listener doesn't run during seeding)
        $freePortfolio = Portfolio::create([
            'user_id' => $freeUser->id,
            'name' => 'Default Portfolio',
            'is_default' => true,
            'balance' => 10000,
            'currency' => 'USD',
        ]);

        // Create sample trades for free user
        Trade::create([
            'user_id' => $freeUser->id,
            'portfolio_id' => $freePortfolio->id,
            'symbol' => 'BTC/USD',
            'type' => 'buy',
            'volume' => 0.5,
            'entry_price' => 45000.00,
            'exit_price' => null,
            'status' => 'open',
            'profit_loss' => null,
            'opened_at' => now()->subDays(2),
            'closed_at' => null,
            'notes' => 'Long position on Bitcoin',
        ]);

        Trade::create([
            'user_id' => $freeUser->id,
            'portfolio_id' => $freePortfolio->id,
            'symbol' => 'ETH/USD',
            'type' => 'buy',
            'volume' => 5,
            'entry_price' => 3000.00,
            'exit_price' => 3200.00,
            'status' => 'closed',
            'profit_loss' => 1000.00,
            'opened_at' => now()->subDays(5),
            'closed_at' => now()->subDays(1),
            'notes' => 'Short term ETH trade',
        ]);

        // Create journal entry
        JournalEntry::create([
            'user_id' => $freeUser->id,
            'trade_id' => null,
            'entry_date' => now()->subDays(1),
            'title' => 'Trading Strategy Notes',
            'content' => 'Today I learned the importance of stop-loss orders. Will implement strict risk management rules.',
            'screenshot_path' => null,
        ]);

        // Create watchlist
        $watchlist = Watchlist::create([
            'user_id' => $freeUser->id,
            'name' => 'Favorites',
        ]);

        WatchlistItem::create([
            'watchlist_id' => $watchlist->id,
            'symbol' => 'BTC/USD',
            'notes' => 'Primary crypto asset',
        ]);

        WatchlistItem::create([
            'watchlist_id' => $watchlist->id,
            'symbol' => 'ETH/USD',
            'notes' => 'Secondary position',
        ]);

        // Create Pro Tier User
        $proUser = User::factory()->create([
            'name' => 'Pro User',
            'email' => 'pro@ultrader.test',
            'password' => Hash::make('password'),
            'tier' => 'pro',
        ]);

        // Create default portfolio for pro user
        $proPortfolio = Portfolio::create([
            'user_id' => $proUser->id,
            'name' => 'Default Portfolio',
            'is_default' => true,
            'balance' => 50000,
            'currency' => 'USD',
        ]);

        // Create sample trades for pro user
        Trade::create([
            'user_id' => $proUser->id,
            'portfolio_id' => $proPortfolio->id,
            'symbol' => 'AAPL',
            'type' => 'buy',
            'volume' => 100,
            'entry_price' => 150.00,
            'exit_price' => null,
            'status' => 'open',
            'profit_loss' => null,
            'opened_at' => now()->subDays(3),
            'closed_at' => null,
            'notes' => 'Long term hold on Apple',
        ]);

        Trade::create([
            'user_id' => $proUser->id,
            'portfolio_id' => $proPortfolio->id,
            'symbol' => 'TSLA',
            'type' => 'sell',
            'volume' => 50,
            'entry_price' => 200.00,
            'exit_price' => 180.00,
            'status' => 'closed',
            'profit_loss' => 1000.00,
            'opened_at' => now()->subDays(7),
            'closed_at' => now()->subDays(2),
            'notes' => 'Tesla short position',
        ]);
    }
}
