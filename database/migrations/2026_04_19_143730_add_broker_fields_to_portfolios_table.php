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
        Schema::table('portfolios', function (Blueprint $table) {
            $table->string('connection_type')->default('manual')->after('currency'); // manual, broker
            $table->string('broker_platform')->nullable()->after('connection_type'); // mt4, mt5
            $table->string('meta_api_account_id')->nullable()->after('broker_platform');
            $table->string('broker_server')->nullable()->after('meta_api_account_id');
            $table->string('connection_status')->default('disconnected')->after('broker_server');
            $table->timestamp('last_sync_at')->nullable()->after('connection_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('portfolios', function (Blueprint $table) {
            $table->dropColumn([
                'connection_type',
                'broker_platform',
                'meta_api_account_id',
                'broker_server',
                'connection_status',
                'last_sync_at',
            ]);
        });
    }
};
