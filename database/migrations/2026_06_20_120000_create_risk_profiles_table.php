<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('portfolio_id')->constrained()->restrictOnDelete();

            $table->string('name', 100)->nullable();

            // Risk limits
            $table->decimal('risk_per_trade_percent', 5, 2)->default(1.00);
            $table->decimal('max_daily_loss_percent', 5, 2)->default(3.00);
            $table->decimal('max_weekly_loss_percent', 5, 2)->default(6.00);
            $table->decimal('max_open_risk_percent', 5, 2)->default(5.00);
            $table->unsignedInteger('max_trades_per_day')->nullable()->default(3);
            $table->decimal('min_risk_reward_ratio', 5, 2)->default(2.00);

            // Rules
            $table->boolean('require_stop_loss')->default(true);
            $table->unsignedInteger('cooldown_after_losses')->nullable()->default(2);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Indexes
            $table->index('user_id');
            $table->index('portfolio_id');
            $table->index(['user_id', 'portfolio_id']);
            $table->index(['user_id', 'portfolio_id', 'is_active'], 'risk_profiles_user_portfolio_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_profiles');
    }
};
