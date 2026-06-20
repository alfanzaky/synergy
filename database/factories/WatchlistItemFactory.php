<?php

namespace Database\Factories;

use App\Models\Symbol;
use App\Models\Watchlist;
use App\Models\WatchlistItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WatchlistItem>
 */
class WatchlistItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'watchlist_id' => Watchlist::factory(),
            'symbol_id' => Symbol::factory(),
            'is_pinned' => false,
        ];
    }
}
