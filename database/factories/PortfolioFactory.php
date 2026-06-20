<?php

namespace Database\Factories;

use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Portfolio>
 */
class PortfolioFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(2, asText: true).' Account',
            'is_default' => false,
            'balance' => fake()->randomFloat(2, 0, 100000),
            'currency' => 'USD',
            'connection_type' => 'manual',
            'broker_platform' => null,
            'meta_api_account_id' => null,
            'broker_server' => null,
            'connection_status' => 'disconnected',
            'last_sync_at' => null,
            'webhook_token' => Str::random(32),
            'broker_timezone' => 0,
        ];
    }

    /**
     * State: portfolio dengan koneksi broker MT5 aktif.
     */
    public function connectedBroker(): static
    {
        return $this->state(fn () => [
            'connection_type' => 'broker',
            'broker_platform' => 'mt5',
            'connection_status' => 'connected',
            'last_sync_at' => now(),
        ]);
    }

    /**
     * State: portfolio default user.
     */
    public function asDefault(): static
    {
        return $this->state(fn () => ['is_default' => true]);
    }
}
