<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add a composite unique index on (portfolio_id, external_id) to enable
     * bulk upsert() operations in SyncService::syncOpenPositions().
     *
     * Without this index, Trade::upsert() cannot determine which rows to update
     * vs insert — it would always INSERT and cause duplicate key errors.
     *
     * NULL external_id rows (manual trades) are safely excluded because MySQL
     * treats each NULL as distinct in a unique index.
     */
    public function up(): void
    {
        Schema::table('trades', function (Blueprint $table) {
            $table->unique(['portfolio_id', 'external_id'], 'trades_portfolio_external_unique');
        });
    }

    public function down(): void
    {
        Schema::table('trades', function (Blueprint $table) {
            $table->dropUnique('trades_portfolio_external_unique');
        });
    }
};
