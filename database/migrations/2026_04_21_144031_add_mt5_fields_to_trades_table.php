<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('trades', function (Blueprint $table) {
            // MT5 closing deal ticket — used as idempotency key for history sync
            $table->string('mt5_deal_ticket')->nullable()->after('external_id')->index();

            // Swap & commission as reported directly by MT5 (more accurate than calculated)
            $table->decimal('swap', 15, 2)->nullable()->after('profit_loss')->default(0);
            $table->decimal('commission', 15, 2)->nullable()->after('swap')->default(0);

            // Unique guard: prevent double-recording the same closing deal
            $table->unique(['portfolio_id', 'mt5_deal_ticket'], 'trades_portfolio_deal_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trades', function (Blueprint $table) {
            $table->dropUnique('trades_portfolio_deal_unique');
            $table->dropColumn(['mt5_deal_ticket', 'swap', 'commission']);
        });
    }
};
