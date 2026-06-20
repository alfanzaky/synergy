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
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->string('type')->default('trade_review')->index();
            $table->string('setup_type')->nullable();
            $table->string('session')->nullable();
            $table->string('market_condition')->nullable();
            $table->string('emotion')->nullable();
            $table->json('mistake_tags')->nullable();
            $table->unsignedTinyInteger('discipline_score')->nullable();
            $table->boolean('followed_plan')->nullable();
            $table->boolean('respected_risk')->nullable();
            $table->boolean('overtraded')->default(false);
            $table->boolean('revenge_traded')->default(false);
            $table->decimal('net_pnl', 15, 2)->nullable();
            $table->unsignedInteger('total_trades')->nullable();
            $table->text('lesson')->nullable();
            $table->text('tomorrow_focus')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropColumn([
                'type',
                'setup_type',
                'session',
                'market_condition',
                'emotion',
                'mistake_tags',
                'discipline_score',
                'followed_plan',
                'respected_risk',
                'overtraded',
                'revenge_traded',
                'net_pnl',
                'total_trades',
                'lesson',
                'tomorrow_focus',
            ]);
        });
    }
};
