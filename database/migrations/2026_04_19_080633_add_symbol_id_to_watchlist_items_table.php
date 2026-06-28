<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('watchlist_items', function (Blueprint $table) {
            // Tambah kolom sebagai nullable dulu untuk migrasi data
            $table->foreignId('symbol_id')->after('watchlist_id')->nullable()->constrained('symbols')->restrictOnDelete();
        });

        // Migrasi Data: Pindahkan string "symbol" ke tabel "symbols"
        $items = DB::table('watchlist_items')->get();
        foreach ($items as $item) {
            // Find or create the symbol in master table
            $symbolId = DB::table('symbols')->where('symbol', $item->symbol)->value('id');

            if (! $symbolId) {
                // Default metadata (akan diperbarui oleh background job nanti)
                $symbolId = DB::table('symbols')->insertGetId([
                    'symbol' => $item->symbol,
                    'type' => 'crypto', // default
                    'source' => 'binance', // default
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('watchlist_items')->where('id', $item->id)->update(['symbol_id' => $symbolId]);
        }

        Schema::table('watchlist_items', function (Blueprint $table) {
            // Tambah indeks biasa untuk watchlist_id agar foreign key tetap valid saat unique index dihapus
            $table->index('watchlist_id');

            // Sekarang aman untuk menghapus unique constraint lama
            $table->dropUnique(['watchlist_id', 'symbol']);

            // Hapus index biasa
            $table->dropIndex(['symbol']);

            // Hapus kolom lama
            $table->dropColumn('symbol');

            // Jadikan not nullable dan tambah unique baru
            $table->unsignedBigInteger('symbol_id')->nullable(false)->change();
            $table->unique(['watchlist_id', 'symbol_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('watchlist_items', function (Blueprint $table) {
            $table->string('symbol', 20)->after('watchlist_id')->nullable();
        });

        // Migrasi balik data (opsional tapi baik untuk integritas)
        $items = DB::table('watchlist_items')->get();
        foreach ($items as $item) {
            $symbolStr = DB::table('symbols')->where('id', $item->symbol_id)->value('symbol');
            DB::table('watchlist_items')->where('id', $item->id)->update(['symbol' => $symbolStr]);
        }

        Schema::table('watchlist_items', function (Blueprint $table) {
            $table->dropForeign(['symbol_id']);
            $table->dropColumn('symbol_id');
            $table->unique(['watchlist_id', 'symbol']);
        });
    }
};
