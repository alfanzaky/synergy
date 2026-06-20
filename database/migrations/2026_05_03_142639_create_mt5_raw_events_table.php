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
        Schema::create('mt5_raw_events', function (Blueprint $table) {
            $table->id();

            // Relasi ke portfolio
            $table->unsignedBigInteger('portfolio_id')->index();

            // Sequence dari MQL5 untuk deteksi Out-of-Order & Gaps
            $table->unsignedBigInteger('broker_sequence');

            // Jenis event: account (saldo), trade (posisi), price (tick), sync (full state)
            $table->string('event_type', 20);

            // Data mentah dari MT5
            $table->json('payload');

            // Timestamp milidetik dari MT5 untuk presisi tinggi
            $table->unsignedBigInteger('broker_timestamp_ms');

            // Penanda apakah event sudah diproses oleh Job Sync
            $table->timestamp('processed_at')->nullable()->index();

            $table->timestamps();

            // Constraint: Satu sequence hanya boleh ada satu per portfolio (Idempotency)
            $table->unique(['portfolio_id', 'broker_sequence'], 'idx_portfolio_sequence');

            // Index untuk pembersihan data lama (cleanup)
            $table->index(['processed_at', 'created_at'], 'idx_stale_cleanup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mt5_raw_events');
    }
};
