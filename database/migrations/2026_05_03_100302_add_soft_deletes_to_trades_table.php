<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Menambahkan kolom deleted_at untuk soft deletes pada tabel trades.
     * Data trade yang dihapus user akan dipertahankan untuk keperluan audit trail
     * dan memungkinkan recovery jika diperlukan.
     */
    public function up(): void
    {
        Schema::table('trades', function (Blueprint $table) {
            $table->softDeletes()->after('closed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trades', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
