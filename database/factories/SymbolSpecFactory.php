<?php

namespace Database\Factories;

use App\Models\SymbolSpec;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SymbolSpec>
 */
class SymbolSpecFactory extends Factory
{
    protected $model = SymbolSpec::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'portfolio_id' => null, // null means global
            'portfolio_scope' => 0,
            'symbol_original' => 'XAUUSD',
            'symbol_key' => 'XAUUSD',
            'canonical_symbol' => 'XAUUSD',
            'contract_size' => 100,
            'tick_size' => 0.01,
            'tick_value' => 1.0,
            'point' => 0.01,
            'digits' => 2,
            'profit_currency' => 'USD',
            'base_currency' => 'XAU',
            'quote_currency' => 'USD',
            'source' => 'default',
        ];
    }

    public function eurusd(): static
    {
        return $this->state(fn (array $attributes) => [
            'symbol_original' => 'EURUSD',
            'symbol_key' => 'EURUSD',
            'canonical_symbol' => 'EURUSD',
            'contract_size' => 100000,
            'tick_size' => 0.00001,
            'tick_value' => 1.0,
            'point' => 0.00001,
            'digits' => 5,
            'profit_currency' => 'USD',
            'base_currency' => 'EUR',
            'quote_currency' => 'USD',
        ]);
    }

    public function xagusd(): static
    {
        return $this->state(fn (array $attributes) => [
            'symbol_original' => 'XAGUSD',
            'symbol_key' => 'XAGUSD',
            'canonical_symbol' => 'XAGUSD',
            'contract_size' => 5000,
            'tick_size' => 0.001,
            'tick_value' => 5.0,
            'point' => 0.001,
            'digits' => 3,
            'profit_currency' => 'USD',
            'base_currency' => 'XAG',
            'quote_currency' => 'USD',
        ]);
    }

    public function btcusd(): static
    {
        return $this->state(fn (array $attributes) => [
            'symbol_original' => 'BTCUSD',
            'symbol_key' => 'BTCUSD',
            'canonical_symbol' => 'BTCUSD',
            'contract_size' => 1,
            'tick_size' => 0.01,
            'tick_value' => 1.0,
            'point' => 0.01,
            'digits' => 2,
            'profit_currency' => 'USD',
            'base_currency' => 'BTC',
            'quote_currency' => 'USD',
        ]);
    }
}
