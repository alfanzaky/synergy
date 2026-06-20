<?php

namespace Database\Factories;

use App\Enums\TradePlanBias;
use App\Enums\TradePlanStatus;
use App\Models\Portfolio;
use App\Models\TradePlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TradePlan>
 */
class TradePlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $entry = $this->faker->randomFloat(5, 1.0, 2.0);
        $sl = $entry - $this->faker->randomFloat(5, 0.002, 0.010);
        $tp = $entry + $this->faker->randomFloat(5, 0.006, 0.030);

        return [
            'user_id' => User::factory(),
            'portfolio_id' => Portfolio::factory(),
            'trade_id' => null,
            'symbol' => $this->faker->randomElement(['EURUSD', 'GBPUSD', 'XAUUSD', 'BTCUSD']),
            'bias' => $this->faker->randomElement(TradePlanBias::cases())->value,
            'timeframe' => $this->faker->randomElement(['M5', 'M15', 'H1', 'H4', 'D1']),
            'setup_type' => $this->faker->randomElement([
                'liquidity_sweep',
                'breakout_retest',
                'order_block',
                'fvg_retest',
                'support_resistance',
                'trend_continuation',
            ]),
            'entry_price' => $entry,
            'stop_loss' => $sl,
            'take_profit' => $tp,
            'risk_percent' => $this->faker->randomFloat(2, 0.5, 2.0),
            'risk_amount' => null,
            'lot_size' => null,
            'rr_ratio' => null,
            'score' => 0,
            'status' => TradePlanStatus::DRAFT->value,
            'notes' => null,
            'invalidation_reason' => null,
            'planned_at' => null,
            'executed_at' => null,
            'cancelled_at' => null,
        ];
    }

    /**
     * Mark the trade plan as planned.
     */
    public function planned(): static
    {
        return $this->state(['status' => TradePlanStatus::PLANNED->value, 'planned_at' => now()]);
    }

    /**
     * Mark the trade plan as executed (immutable).
     */
    public function executed(): static
    {
        return $this->state(['status' => TradePlanStatus::EXECUTED->value, 'executed_at' => now()]);
    }

    /**
     * Mark the trade plan as cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(['status' => TradePlanStatus::CANCELLED->value, 'cancelled_at' => now()]);
    }
}
