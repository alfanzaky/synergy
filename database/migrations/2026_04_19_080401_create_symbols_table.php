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
        Schema::create('symbols', function (Blueprint $table) {
            $table->id();
            $table->string('symbol', 20)->unique(); // Identifier utama (XAUUSD, BTCUSD)
            $table->string('api_ticker', 50)->nullable(); // Simbol asli API (PAXGUSDT, dsb)
            $table->string('name')->nullable(); // Nama lengkap (Bitcoin, Gold Spot)
            $table->string('type', 20); // crypto, metal, forex, index
            $table->string('source', 20); // binance, goldapi, exchangerate
            $table->decimal('price', 18, 8)->nullable(); // Harga terakhir
            $table->decimal('change_24h', 8, 2)->default(0); // Perubahan dalam %
            $table->timestamp('last_synced_at')->nullable(); // Waktu sinkron terakhir
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('symbols');
    }
};
