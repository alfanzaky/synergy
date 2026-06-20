<?php

namespace Tests\Feature\MetaTrader;

use App\Models\Mt5RawEvent;
use App\Models\Portfolio;
use App\Models\SymbolSpec;
use App\Services\MetaTrader\SymbolSpecsSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SymbolSpecsSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_symbol_specs_payload_creates_row_and_persists_supported_fields(): void
    {
        $portfolio = Portfolio::factory()->create(['broker_server' => 'Demo-Server']);

        $this->processSymbolSpecs($portfolio, [
            $this->specPayload([
                'symbol' => 'XAUUSD.m',
                'digits' => 2,
                'point' => 0.01,
                'contract_size' => 100,
                'tick_size' => 0.01,
                'tick_value' => 1,
                'volume_min' => 0.01,
                'volume_max' => 100,
                'volume_step' => 0.01,
                'profit_currency' => 'USD',
                'margin_currency' => 'USD',
                'base_currency' => 'XAU',
                'trade_calc_mode' => 2,
            ]),
        ]);

        $spec = SymbolSpec::query()
            ->where('portfolio_id', $portfolio->id)
            ->where('symbol_key', 'XAUUSD.M')
            ->firstOrFail();

        $this->assertSame($portfolio->id, $spec->portfolio_scope);
        $this->assertSame('Demo-Server', $spec->broker_server);
        $this->assertSame('XAUUSD.M', $spec->symbol_original);
        $this->assertSame('XAUUSD.M', $spec->symbol_key);
        $this->assertSame('XAUUSD', $spec->canonical_symbol);
        $this->assertSame('100.00000000', $spec->contract_size);
        $this->assertSame('0.01000000', $spec->tick_size);
        $this->assertSame('1.00000000', $spec->tick_value);
        $this->assertSame('0.01000000', $spec->volume_min);
        $this->assertSame('100.00000000', $spec->volume_max);
        $this->assertSame('0.01000000', $spec->volume_step);
        $this->assertSame('0.01000000', $spec->point);
        $this->assertSame(2, $spec->digits);
        $this->assertSame('USD', $spec->profit_currency);
        $this->assertSame('USD', $spec->margin_currency);
        $this->assertSame('XAU', $spec->base_currency);
        $this->assertSame('2', $spec->trade_calc_mode);
        $this->assertSame('mt5', $spec->source);
        $this->assertSame('XAUUSD.m', $spec->raw_payload['symbol']);
        $this->assertNotNull($spec->last_synced_at);
    }

    public function test_repeated_same_portfolio_and_symbol_updates_existing_row_without_duplicate(): void
    {
        $portfolio = Portfolio::factory()->create(['broker_server' => 'Demo-Server']);

        $this->processSymbolSpecs($portfolio, [
            $this->specPayload([
                'symbol' => 'XAUUSD.m',
                'tick_value' => 1,
                'volume_max' => 100,
            ]),
        ], brokerSequence: 2001);

        $original = SymbolSpec::query()
            ->where('portfolio_id', $portfolio->id)
            ->where('symbol_key', 'XAUUSD.M')
            ->firstOrFail();

        $this->processSymbolSpecs($portfolio, [
            $this->specPayload([
                'symbol' => 'XAUUSD.m',
                'tick_value' => 1.25,
                'volume_max' => 200,
            ]),
        ], brokerSequence: 2002);

        $updated = $original->fresh();

        $this->assertDatabaseCount('symbol_specs', 1);
        $this->assertSame($original->id, $updated->id);
        $this->assertSame('1.25000000', $updated->tick_value);
        $this->assertSame('200.00000000', $updated->volume_max);
        $this->assertSame(1.25, $updated->raw_payload['tick_value']);
    }

    public function test_same_symbol_in_different_portfolios_creates_separate_rows(): void
    {
        $firstPortfolio = Portfolio::factory()->create(['broker_server' => 'First-Server']);
        $secondPortfolio = Portfolio::factory()->create(['broker_server' => 'Second-Server']);

        $this->processSymbolSpecs($firstPortfolio, [
            $this->specPayload(['symbol' => 'EURUSD', 'tick_value' => 1]),
        ], brokerSequence: 3001);

        $this->processSymbolSpecs($secondPortfolio, [
            $this->specPayload(['symbol' => 'EURUSD', 'tick_value' => 2]),
        ], brokerSequence: 3002);

        $this->assertDatabaseCount('symbol_specs', 2);
        $this->assertDatabaseHas('symbol_specs', [
            'portfolio_id' => $firstPortfolio->id,
            'portfolio_scope' => $firstPortfolio->id,
            'symbol_key' => 'EURUSD',
            'tick_value' => '1.00000000',
        ]);
        $this->assertDatabaseHas('symbol_specs', [
            'portfolio_id' => $secondPortfolio->id,
            'portfolio_scope' => $secondPortfolio->id,
            'symbol_key' => 'EURUSD',
            'tick_value' => '2.00000000',
        ]);
    }

    public function test_price_only_symbols_payload_is_not_imported_as_contract_specs(): void
    {
        $portfolio = Portfolio::factory()->create(['broker_server' => 'Demo-Server']);

        $rawEvent = Mt5RawEvent::create([
            'portfolio_id' => $portfolio->id,
            'broker_sequence' => 4001,
            'event_type' => 'symbol_specs',
            'payload' => [
                'type' => 'symbol_specs',
                'session_id' => 'price-only-symbols',
                'symbols' => [[
                    'symbol' => 'XAUUSD.m',
                    'bid' => 2350.12,
                    'ask' => 2350.32,
                    'last' => 2350.20,
                    'spread' => 20,
                ]],
            ],
            'broker_timestamp_ms' => 4,
        ]);

        app(SymbolSpecsSyncService::class)->process($rawEvent);

        $this->assertDatabaseCount('symbol_specs', 0);
        $this->assertNotNull($rawEvent->fresh()->processed_at);
    }

    public function test_legacy_symbols_payload_imports_only_items_that_look_like_specs(): void
    {
        $portfolio = Portfolio::factory()->create(['broker_server' => 'Demo-Server']);

        $rawEvent = Mt5RawEvent::create([
            'portfolio_id' => $portfolio->id,
            'broker_sequence' => 5001,
            'event_type' => 'symbol_specs',
            'payload' => [
                'type' => 'symbol_specs',
                'session_id' => 'legacy-symbols',
                'symbols' => [
                    [
                        'symbol' => 'XAUUSD.m',
                        'bid' => 2350.12,
                        'ask' => 2350.32,
                        'last' => 2350.20,
                        'spread' => 20,
                    ],
                    $this->specPayload(['symbol' => 'EURUSD', 'tick_value' => 1]),
                ],
            ],
            'broker_timestamp_ms' => 5,
        ]);

        app(SymbolSpecsSyncService::class)->process($rawEvent);

        $this->assertDatabaseCount('symbol_specs', 1);
        $this->assertDatabaseHas('symbol_specs', [
            'portfolio_id' => $portfolio->id,
            'symbol_key' => 'EURUSD',
        ]);
        $this->assertDatabaseMissing('symbol_specs', [
            'portfolio_id' => $portfolio->id,
            'symbol_key' => 'XAUUSD.M',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $symbolSpecs
     */
    private function processSymbolSpecs(Portfolio $portfolio, array $symbolSpecs, int $brokerSequence = 1001): void
    {
        app(SymbolSpecsSyncService::class)->process(Mt5RawEvent::create([
            'portfolio_id' => $portfolio->id,
            'broker_sequence' => $brokerSequence,
            'event_type' => 'symbol_specs',
            'payload' => [
                'type' => 'symbol_specs',
                'session_id' => 'spec-'.$brokerSequence,
                'account' => [
                    'login' => '123456',
                    'server' => $portfolio->broker_server,
                ],
                'symbol_specs' => $symbolSpecs,
            ],
            'broker_timestamp_ms' => $brokerSequence,
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private function specPayload(array $overrides = []): array
    {
        return array_merge([
            'symbol' => 'XAUUSD.m',
            'digits' => 2,
            'point' => 0.01,
            'contract_size' => 100,
            'tick_size' => 0.01,
            'tick_value' => 1,
            'volume_min' => 0.01,
            'volume_max' => 100,
            'volume_step' => 0.01,
            'profit_currency' => 'USD',
            'margin_currency' => 'USD',
            'base_currency' => 'XAU',
            'trade_calc_mode' => 2,
        ], $overrides);
    }
}
