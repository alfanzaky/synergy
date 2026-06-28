<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mt5_sync_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->restrictOnDelete();
            $table->string('external_session_id')->nullable()->index();
            $table->string('account_login')->nullable()->index();
            $table->string('server')->nullable()->index();
            $table->enum('mode', ['bootstrap', 'live', 'symbol_specs'])->index();
            $table->enum('status', ['pending', 'running', 'completed', 'failed'])->default('pending')->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('last_batch_number')->nullable();
            $table->unsignedInteger('total_batches')->nullable();
            $table->text('last_error')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['portfolio_id', 'mode', 'status']);
            $table->index(['portfolio_id', 'external_session_id', 'mode'], 'mt5_sessions_external_mode_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mt5_sync_sessions');
    }
};
