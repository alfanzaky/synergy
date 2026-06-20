<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portfolios', function (Blueprint $table): void {
            $table->string('mt5_sync_status')->default('pending_bootstrap')->after('connection_status');
            $table->string('symbol_specs_status')->default('pending')->after('mt5_sync_status');
            $table->string('last_synced_deal_ticket')->nullable()->after('last_sync_at');
            $table->timestamp('last_synced_deal_time')->nullable()->after('last_synced_deal_ticket');
        });
    }

    public function down(): void
    {
        Schema::table('portfolios', function (Blueprint $table): void {
            $table->dropColumn([
                'mt5_sync_status',
                'symbol_specs_status',
                'last_synced_deal_ticket',
                'last_synced_deal_time',
            ]);
        });
    }
};
