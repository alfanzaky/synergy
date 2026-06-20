<?php

namespace Tests\Unit\Services;

use App\Enums\RiskStatus;
use App\Models\Portfolio;
use App\Models\RiskProfile;
use App\Models\SymbolSpec;
use App\Models\User;
use App\Services\Risk\RiskCalculationResult;
use App\Services\Risk\RiskPositionSizeService;
use PHPUnit\Framework\TestCase;

class RiskPositionSizeServiceTest extends TestCase
{
    private RiskPositionSizeService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new RiskPositionSizeService();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Core calculation tests (using reflection to test normalizeVolume)
    // ─────────────────────────────────────────────────────────────────────────

    public function test_normalize_volume_floors_to_step(): void
    {
        $spec = $this->makeSpec([
            'volume_min'  => 0.01,
            'volume_max'  => 100.0,
            'volume_step' => 0.01,
        ]);

        $result = $this->invokeNormalize(0.157, $spec);
        $this->assertSame(0.15, round($result, 2));
    }

    public function test_normalize_volume_clamps_to_min(): void
    {
        $spec = $this->makeSpec([
            'volume_min'  => 0.01,
            'volume_max'  => 100.0,
            'volume_step' => 0.01,
        ]);

        $result = $this->invokeNormalize(0.001, $spec);
        $this->assertSame(0.01, round($result, 2));
    }

    public function test_normalize_volume_clamps_to_max(): void
    {
        $spec = $this->makeSpec([
            'volume_min'  => 0.01,
            'volume_max'  => 50.0,
            'volume_step' => 0.01,
        ]);

        $result = $this->invokeNormalize(999.0, $spec);
        $this->assertSame(50.0, round($result, 2));
    }

    public function test_normalize_volume_with_larger_step(): void
    {
        $spec = $this->makeSpec([
            'volume_min'  => 0.1,
            'volume_max'  => 100.0,
            'volume_step' => 0.1,
        ]);

        // 0.37 should floor to 0.3
        $result = $this->invokeNormalize(0.37, $spec);
        $this->assertEqualsWithDelta(0.3, $result, 0.0001);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // RiskCalculationResult value object
    // ─────────────────────────────────────────────────────────────────────────

    public function test_result_to_array_includes_all_fields(): void
    {
        $result = new RiskCalculationResult(
            symbol:             'EURUSD',
            brokerSymbol:       'EURUSD.m',
            direction:          'buy',
            entryPrice:         1.10000,
            stopLoss:           1.09500,
            takeProfit:         1.11500,
            riskMode:           'percent',
            riskValue:          1.0,
            riskAmount:         100.0,
            stopDistance:       0.005,
            recommendedVolume:  0.20,
            normalizedVolume:   0.20,
            potentialLoss:      100.0,
            potentialProfit:    300.0,
            riskRewardRatio:    3.0,
            status:             RiskStatus::SAFE,
            warnings:           [],
            symbolSpecSnapshot: ['tick_size' => 0.00001],
            priceSnapshot:      ['balance' => 10000],
        );

        $array = $result->toArray();

        $this->assertSame('EURUSD', $array['symbol']);
        $this->assertSame('EURUSD.m', $array['broker_symbol']);
        $this->assertSame('buy', $array['direction']);
        $this->assertSame(1.10000, $array['entry_price']);
        $this->assertSame('safe', $array['status']);
        $this->assertSame(3.0, $array['risk_reward_ratio']);
        $this->assertIsArray($array['symbol_spec_snapshot']);
        $this->assertIsArray($array['price_snapshot']);
        $this->assertEmpty($array['warnings']);
    }

    public function test_blocked_result_has_null_calculations(): void
    {
        $result = new RiskCalculationResult(
            symbol:             'XAUUSD',
            brokerSymbol:       null,
            direction:          'sell',
            entryPrice:         2350.0,
            stopLoss:           null,
            takeProfit:         null,
            riskMode:           'percent',
            riskValue:          1.0,
            riskAmount:         null,
            stopDistance:       null,
            recommendedVolume:  null,
            normalizedVolume:   null,
            potentialLoss:      null,
            potentialProfit:    null,
            riskRewardRatio:    null,
            status:             RiskStatus::BLOCKED,
            warnings:           ['Stop loss is required.'],
            symbolSpecSnapshot: null,
            priceSnapshot:      null,
        );

        $array = $result->toArray();

        $this->assertSame('blocked', $array['status']);
        $this->assertNull($array['risk_amount']);
        $this->assertNull($array['normalized_volume']);
        $this->assertCount(1, $array['warnings']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function makeSpec(array $overrides = []): SymbolSpec
    {
        return new SymbolSpec(array_merge([
            'symbol_original'  => 'EURUSD',
            'symbol_key'       => 'eurusd',
            'canonical_symbol' => 'EURUSD',
            'contract_size'    => 100000,
            'tick_size'        => 0.00001,
            'tick_value'       => 1.0,
            'volume_min'       => 0.01,
            'volume_max'       => 100.0,
            'volume_step'      => 0.01,
            'source'           => 'default',
        ], $overrides));
    }

    /**
     * Invoke the private normalizeVolume method via reflection.
     */
    private function invokeNormalize(float $rawVolume, SymbolSpec $spec): float
    {
        $reflection = new \ReflectionMethod($this->service, 'normalizeVolume');
        $reflection->setAccessible(true);

        return $reflection->invoke($this->service, $rawVolume, $spec);
    }
}
