<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('symbol_specs', function (Blueprint $table): void {
            $table->string('broker_server')->nullable()->after('portfolio_scope')->index();
            $table->decimal('volume_min', 20, 8)->nullable()->after('tick_value');
            $table->decimal('volume_max', 20, 8)->nullable()->after('volume_min');
            $table->decimal('volume_step', 20, 8)->nullable()->after('volume_max');
            $table->string('margin_currency', 10)->nullable()->after('profit_currency');
            $table->string('trade_calc_mode')->nullable()->after('quote_currency');
            $table->json('raw_payload')->nullable()->after('trade_calc_mode');
        });
    }

    public function down(): void
    {
        Schema::table('symbol_specs', function (Blueprint $table): void {
            $table->dropColumn([
                'broker_server',
                'volume_min',
                'volume_max',
                'volume_step',
                'margin_currency',
                'trade_calc_mode',
                'raw_payload',
            ]);
        });
    }
};
