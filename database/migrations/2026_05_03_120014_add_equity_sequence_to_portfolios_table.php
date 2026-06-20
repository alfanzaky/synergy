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
            // equity_last_updated_at: Digunakan untuk ordering guarantee (monotonic check)
            // Menyimpan timestamp broker (dalam detik/milidetik) untuk mencegah data out-of-order.
            $blueprint->unsignedBigInteger('equity_last_updated_at')->default(0)->after('equity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portfolios', function (Blueprint $blueprint) {
            $blueprint->dropColumn('equity_last_updated_at');
        });
    }
};
