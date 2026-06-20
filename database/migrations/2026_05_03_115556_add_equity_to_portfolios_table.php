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
        Schema::table('portfolios', function (Blueprint $blueprint) {
            // equity: Snapshot nilai portfolio real-time (Balance + Floating PnL)
            $blueprint->decimal('equity', 15, 2)->default(0.00)->after('balance');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portfolios', function (Blueprint $blueprint) {
            $blueprint->dropColumn('equity');
        });
    }
};
