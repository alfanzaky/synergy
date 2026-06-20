<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trade_plans', function (Blueprint $table): void {
            // ─── Market Analysis ────────────────────────────────────────────────
            $table->string('market_bias', 20)->nullable()->after('bias');     // bullish|bearish|sideways|not_sure
            $table->json('bias_reasons')->nullable()->after('market_bias');    // array of selected reason slugs

            // ─── Multi-timeframe Analysis ────────────────────────────────────────
            $table->string('htf_type', 30)->nullable()->after('setup_type');  // trending|pullback|consolidation|reversal|unknown
            $table->text('htf_note')->nullable()->after('htf_type');
            $table->string('ltf_type', 30)->nullable()->after('htf_note');    // breakout|retest|fakeout|pullback|range|unknown
            $table->text('ltf_note')->nullable()->after('ltf_type');

            // ─── Key Levels ──────────────────────────────────────────────────────
            $table->decimal('support_level', 18, 8)->nullable()->after('take_profit');
            $table->decimal('resistance_level', 18, 8)->nullable()->after('support_level');
            $table->decimal('supply_zone', 18, 8)->nullable()->after('resistance_level');
            $table->decimal('demand_zone', 18, 8)->nullable()->after('supply_zone');
            $table->decimal('liquidity_zone', 18, 8)->nullable()->after('demand_zone');
            $table->text('key_levels_note')->nullable()->after('liquidity_zone');

            // ─── Entry Trigger ───────────────────────────────────────────────────
            $table->string('entry_trigger', 50)->nullable()->after('notes');      // primary trigger label
            $table->json('entry_trigger_json')->nullable()->after('entry_trigger'); // {selected: [], custom: ""}

            // ─── Invalidation ────────────────────────────────────────────────────
            $table->text('invalidation_rule')->nullable()->after('entry_trigger_json');

            // ─── Psychology & Scoring ────────────────────────────────────────────
            $table->unsignedTinyInteger('confidence')->nullable()->after('score');       // 0–100
            $table->string('emotion_reason', 30)->nullable()->after('confidence');       // setup_valid|fomo|revenge|bored|recover_loss
            $table->unsignedTinyInteger('planning_score')->nullable()->after('emotion_reason'); // 0–100

            // ─── Lifecycle Timestamps ────────────────────────────────────────────
            $table->timestamp('watch_until')->nullable()->after('cancelled_at');
            $table->timestamp('invalidated_at')->nullable()->after('watch_until');
            $table->timestamp('expired_at')->nullable()->after('invalidated_at');

            // ─── Indexes ─────────────────────────────────────────────────────────
            $table->index(['user_id', 'planning_score']);
        });
    }

    public function down(): void
    {
        Schema::table('trade_plans', function (Blueprint $table): void {
            $table->dropColumn([
                'market_bias',
                'bias_reasons',
                'htf_type',
                'htf_note',
                'ltf_type',
                'ltf_note',
                'support_level',
                'resistance_level',
                'supply_zone',
                'demand_zone',
                'liquidity_zone',
                'key_levels_note',
                'entry_trigger',
                'entry_trigger_json',
                'invalidation_rule',
                'confidence',
                'emotion_reason',
                'planning_score',
                'watch_until',
                'invalidated_at',
                'expired_at',
            ]);
        });
    }
};
