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
        Schema::create('broker_time_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->restrictOnDelete();
            $table->timestamp('observed_at_utc')->index();
            $table->string('source')->default('mt5_ea');
            $table->string('event_type')->nullable()->index();
            $table->string('broker_server')->nullable();
            $table->string('server_time_raw')->nullable();
            $table->string('gmt_time_raw')->nullable();
            $table->integer('server_offset_minutes');
            $table->unsignedBigInteger('broker_timestamp_ms')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->index(['portfolio_id', 'observed_at_utc'], 'idx_broker_time_observation_latest');
            $table->index(['portfolio_id', 'server_offset_minutes'], 'idx_broker_time_observation_offset');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('broker_time_observations');
    }
};
