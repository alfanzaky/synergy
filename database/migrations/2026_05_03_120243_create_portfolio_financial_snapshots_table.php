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
        Schema::create('portfolio_financial_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->restrictOnDelete();

            // Snapshot Data
            $table->decimal('balance', 15, 2);
            $table->decimal('equity', 15, 2);

            // Ordering & Audit Metadata
            // timestamp menyimpan sequence monotonic dari broker atau sistem
            $table->unsignedBigInteger('timestamp');
            $table->string('source')->default('mt5'); // mt5, manual, heal, correction

            $table->timestamp('created_at')->useCurrent();

            // Indexing untuk performa audit trail dan replay
            $table->index(['portfolio_id', 'timestamp']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('portfolio_financial_snapshots');
    }
};
