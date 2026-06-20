<?php

namespace Tests\Unit;

use App\Models\SymbolSpec;
use App\Services\Trading\PnlCalculatorService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PnlCalculatorServiceTest extends TestCase
{
    private PnlCalculatorService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PnlCalculatorService();
    }

    public function test_xauusd_buy_uses_tick_specification(): void
    {
        $result = $this->service->calculate('buy', 2350.00, 2360.00, 0.5, $this->xauusdSpec());

        $this->assertSame(500.00, $result->grossPnl);
        $this->assertSame(500.00, $result->netPnl);
    }

    public function test_xauusd_sell_uses_tick_specification(): void
    {
        $result = $this->service->calculate('sell', 2350.00, 2360.00, 0.5, $this->xauusdSpec());

        $this->assertSame(-500.00, $result->grossPnl);
        $this->assertSame(-500.00, $result->netPnl);
    }

    public function test_commission_subtracts_from_net_pnl(): void
    {
        $result = $this->service->calculate('buy', 2350.00, 2360.00, 0.5, $this->xauusdSpec(), commission: 7.25);

        $this->assertSame(500.00, $result->grossPnl);
        $this->assertSame(492.75, $result->netPnl);
    }

    public function test_swap_adds_to_net_pnl(): void
    {
        $result = $this->service->calculate('buy', 2350.00, 2360.00, 0.5, $this->xauusdSpec(), swap: 4.50);

        $this->assertSame(504.50, $result->netPnl);
    }

    public function test_negative_swap_subtracts_from_net_pnl(): void
    {
        $result = $this->service->calculate('buy', 2350.00, 2360.00, 0.5, $this->xauusdSpec(), swap: -3.75);

        $this->assertSame(496.25, $result->netPnl);
    }

    public function test_tick_size_zero_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculate('buy', 2350.00, 2360.00, 0.5, $this->xauusdSpec([
            'tick_size' => 0,
        ]));
    }

    public function test_tick_value_zero_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculate('buy', 2350.00, 2360.00, 0.5, $this->xauusdSpec([
            'tick_value' => 0,
        ]));
    }

    public function test_null_spec_returns_fallback_warning(): void
    {
        $result = $this->service->calculate('buy', 2350.00, 2360.00, 0.5, null);

        $this->assertSame(5.00, $result->grossPnl);
        $this->assertSame(5.00, $result->netPnl);
        $this->assertSame('fallback', $result->calculationMethod);
        $this->assertNull($result->symbolSpecId);
        $this->assertNotNull($result->warning);
    }

    private function xauusdSpec(array $overrides = []): SymbolSpec
    {
        return new SymbolSpec(array_merge([
            'symbol_original' => 'XAUUSD',
            'symbol_key' => 'XAUUSD',
            'canonical_symbol' => 'XAUUSD',
            'contract_size' => 100,
            'tick_size' => 0.01,
            'tick_value' => 1.0,
            'source' => 'default',
        ], $overrides));
    }
}
