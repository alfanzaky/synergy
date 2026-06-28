<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mt5_staged_deals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->restrictOnDelete();
            $table->foreignId('mt5_sync_session_id')->nullable()->constrained('mt5_sync_sessions')->nullOnDelete();
            $table->string('account_login')->nullable()->index();
            $table->string('server')->nullable()->index();
            $table->string('position_id')->index();
            $table->string('deal_ticket')->index();
            $table->string('entry')->nullable();
            $table->timestamp('deal_time')->nullable();
            $table->json('payload');
            $table->timestamps();

            $table->unique(['portfolio_id', 'position_id', 'deal_ticket'], 'mt5_staged_portfolio_position_deal_unique');
            $table->index(['portfolio_id', 'position_id'], 'mt5_staged_portfolio_position_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mt5_staged_deals');
    }
};
