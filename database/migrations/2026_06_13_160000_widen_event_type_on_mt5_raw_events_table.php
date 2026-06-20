<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Widen mt5_raw_events.event_type from VARCHAR(20) to VARCHAR(64).
 *
 * Root cause: The EA sends bootstrap events with event_type = 'bootstrap_history_batch'
 * (23 characters), which exceeds the original VARCHAR(20) limit and causes SQLSTATE[22001]
 * on MySQL/MariaDB. VARCHAR(64) covers all known MT5 event names with room to grow:
 *
 *   hello                    (5)
 *   heartbeat               (9)
 *   price                   (5)
 *   sync                    (4)
 *   live_sync               (9)
 *   symbol_specs            (12)
 *   bootstrap_history_batch (23)  ← was the failing case
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('mt5_raw_events', function (Blueprint $table) {
            // change() is supported by MySQL, MariaDB, PostgreSQL, and SQLite (via Doctrine DBAL).
            // NOT NULL is preserved because the column carries no ->nullable() modifier.
            $table->string('event_type', 64)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mt5_raw_events', function (Blueprint $table) {
            $table->string('event_type', 20)->change();
        });
    }
};
