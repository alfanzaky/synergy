<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_calculations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('portfolio_id')->constrained()->restrictOnDelete();

            // Symbol context
            $table->string('symbol', 50);
            $table->string('broker_symbol', 50)->nullable();

            // Trade direction & entry
            $table->string('direction', 10);     // buy / sell
            $table->decimal('entry_price', 18, 8);
            $table->decimal('stop_loss', 18, 8)->nullable();
            $table->decimal('take_profit', 18, 8)->nullable();

            // Risk input
            $table->string('risk_mode', 10);     // percent / fixed
            $table->decimal('risk_value', 15, 2);

            // Calculated results
            $table->decimal('risk_amount', 15, 2)->nullable();
            $table->decimal('stop_distance', 18, 8)->nullable();
            $table->decimal('recommended_volume', 15, 8)->nullable();
            $table->decimal('normalized_volume', 15, 8)->nullable();
            $table->decimal('potential_loss', 15, 2)->nullable();
            $table->decimal('potential_profit', 15, 2)->nullable();
            $table->decimal('risk_reward_ratio', 8, 2)->nullable();

            // Status & diagnostics
            $table->string('status', 20);        // safe / caution / blocked
            $table->json('warnings')->nullable();
            $table->json('symbol_spec_snapshot')->nullable();
            $table->json('price_snapshot')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('user_id');
            $table->index('portfolio_id');
            $table->index('symbol');
            $table->index('status');
            $table->index('created_at');
            $table->index(['user_id', 'portfolio_id', 'created_at'], 'risk_calcs_user_portfolio_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_calculations');
    }
};
