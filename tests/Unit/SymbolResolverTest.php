<?php

namespace Tests\Unit;

use App\Services\SymbolResolver;
use Tests\TestCase;

class SymbolResolverTest extends TestCase
{
    protected SymbolResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = new SymbolResolver;
    }

    /** @test */
    public function test_it_resolves_forex_symbols()
    {
        $result = $this->resolver->resolve('EURUSD');
        $this->assertEquals('forex', $result['type']);
        $this->assertEquals('EUR/USD', $result['name']);
        $this->assertEquals('EURUSD', $result['api_ticker']);
    }

    /** @test */
    public function test_it_resolves_forex_with_suffix()
    {
        $result = $this->resolver->resolve('GBPUSD.m');
        $this->assertEquals('forex', $result['type']);
        $this->assertEquals('GBP/USD', $result['name']);
        $this->assertEquals('GBPUSD', $result['api_ticker']);
    }

    /** @test */
    public function test_it_resolves_gold()
    {
        $result = $this->resolver->resolve('XAUUSD.pro');
        $this->assertEquals('metal', $result['type']);
        $this->assertEquals('Gold Spot', $result['name']);
        $this->assertEquals('XAUUSD', $result['api_ticker']);
    }

    /** @test */
    public function test_it_resolves_crypto()
    {
        $result = $this->resolver->resolve('BTCUSD');
        $this->assertEquals('crypto', $result['type']);
        $this->assertEquals('BTC', $result['name']);
        $this->assertEquals('BTCUSD', $result['api_ticker']);
    }

    /** @test */
    public function test_it_resolves_commodities()
    {
        $result = $this->resolver->resolve('USOIL');
        $this->assertEquals('commodity', $result['type']);
        $this->assertEquals('Crude Oil', $result['name']);
    }

    /** @test */
    public function test_it_cleans_various_broker_suffixes()
    {
        $this->assertEquals('EURUSD', $this->resolver->getCleanTicker('EURUSD.m'));
        $this->assertEquals('XAUUSD', $this->resolver->getCleanTicker('XAUUSD.raw'));
        $this->assertEquals('BTCUSD', $this->resolver->getCleanTicker('BTCUSD.pro'));
        $this->assertEquals('GBPUSD', $this->resolver->getCleanTicker('GBPUSD_i'));
    }
}
