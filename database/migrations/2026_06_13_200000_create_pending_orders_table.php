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
        Schema::create('pending_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('portfolio_id')->constrained()->onDelete('cascade');
            $table->string('ticket', 50)->index();
            $table->string('symbol', 20)->index();
            $table->string('type', 30); // buy_limit, sell_limit, buy_stop, sell_stop, buy_stop_limit, sell_stop_limit
            $table->decimal('volume', 15, 8);
            $table->decimal('price_order', 15, 8);
            $table->decimal('price_current', 15, 8)->nullable();
            $table->decimal('sl', 18, 8)->nullable();
            $table->decimal('tp', 18, 8)->nullable();
            $table->timestamp('placed_at')->nullable();
            $table->timestamps();

            $table->unique(['portfolio_id', 'ticket']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pending_orders');
    }
};
