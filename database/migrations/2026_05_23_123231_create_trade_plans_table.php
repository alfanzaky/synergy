<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('portfolio_id')->constrained()->restrictOnDelete();
            $table->foreignId('trade_id')->nullable()->constrained()->nullOnDelete();

            // Trade setup details
            $table->string('symbol', 20);
            $table->string('bias', 20);       // bullish | bearish | neutral
            $table->string('timeframe', 10);
            $table->string('setup_type', 50);

            // Price levels
            $table->decimal('entry_price', 18, 8);
            $table->decimal('stop_loss', 18, 8);
            $table->decimal('take_profit', 18, 8);

            // Risk parameters
            $table->decimal('risk_percent', 5, 2);
            $table->decimal('risk_amount', 15, 2)->nullable();
            $table->decimal('lot_size', 15, 8)->nullable();

            // Computed metrics (stored for reporting)
            $table->decimal('rr_ratio', 8, 2)->nullable();
            $table->unsignedTinyInteger('score')->default(0);

            // Lifecycle
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->text('invalidation_reason')->nullable();
            $table->timestamp('planned_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Indexes for common query patterns
            $table->index(['user_id', 'portfolio_id']);
            $table->index(['user_id', 'status']);
            $table->index(['portfolio_id', 'symbol']);
            $table->index('trade_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_plans');
    }
};
