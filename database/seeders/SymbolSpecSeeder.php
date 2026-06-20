<?php

namespace Database\Seeders;

use App\Models\SymbolSpec;
use Illuminate\Database\Seeder;

class SymbolSpecSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaults = [
            [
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
            ],
            [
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
                'source' => 'default',
            ],
            [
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
                'source' => 'default',
            ],
            [
                'symbol_original' => 'USDJPY',
                'symbol_key' => 'USDJPY',
                'canonical_symbol' => 'USDJPY',
                'contract_size' => 100000,
                'tick_size' => 0.001,
                'tick_value' => 1.0,
                'point' => 0.001,
                'digits' => 3,
                'profit_currency' => 'JPY',
                'base_currency' => 'USD',
                'quote_currency' => 'JPY',
                'source' => 'default',
            ],
            [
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
                'source' => 'default',
            ],
        ];

        foreach ($defaults as $data) {
            SymbolSpec::updateOrCreate(
                [
                    'portfolio_scope' => 0,
                    'symbol_key' => $data['symbol_key'],
                ],
                $data
            );
        }
    }
}
