<?php

namespace Tests\Feature;

use App\Enums\TradePlanBias;
use App\Enums\TradePlanStatus;
use App\Models\Portfolio;
use App\Models\TradePlan;
use App\Models\User;
use App\Services\Trading\TradePlanService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * TradePlanTest
 *
 * Feature tests for the Trade Planner — Phase 5.
 *
 * Uses an in-memory SQLite schema identical to the migrated structure so tests
 * remain isolated and fast without requiring a running MySQL instance.
 */
class TradePlanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createTestSchema();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Create
    // ─────────────────────────────────────────────────────────────────────────

    /** 1. User can create a trade plan for own portfolio */
    public function test_user_can_create_trade_plan_for_own_portfolio(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        $plan = $this->makePlanViaService($user, $portfolio);

        $this->assertDatabaseHas('trade_plans', [
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol' => 'EURUSD',
        ]);
        $this->assertSame(TradePlanStatus::DRAFT->value, $plan->status->value);
    }

    /** 2. User cannot create trade plan for another user's portfolio */
    public function test_user_cannot_create_trade_plan_for_another_users_portfolio(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $otherPortfolio = Portfolio::factory()->for($other)->create();

        $this->actingAs($user);

        $response = $this->postJson(route('trade-plans.store'), $this->planPayload([
            'portfolio_id' => $otherPortfolio->id,
        ]));

        $response->assertUnprocessable();
        $this->assertDatabaseMissing('trade_plans', ['portfolio_id' => $otherPortfolio->id]);
    }

    /** 3. Symbol is normalized to uppercase */
    public function test_symbol_is_normalized_to_uppercase(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        $this->actingAs($user);

        $response = $this->postJson(route('trade-plans.store'), $this->planPayload([
            'portfolio_id' => $portfolio->id,
            'symbol' => 'eurusd',
        ]));

        $response->assertCreated();
        $this->assertSame('EURUSD', $response->json('symbol'));
    }

    /** 4. RR ratio is calculated on create */
    public function test_rr_ratio_is_calculated_on_create(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        // entry 1.1000, sl 1.0900 (SL dist 100 pip), tp 1.1200 (TP dist 200 pip) → RR = 2.0
        $plan = $this->makePlanViaService($user, $portfolio, [
            'entry_price' => 1.1000,
            'stop_loss' => 1.0900,
            'take_profit' => 1.1200,
        ]);

        $this->assertEqualsWithDelta(2.0, (float) $plan->rr_ratio, 0.01);
    }

    /** 5. Score is calculated on create */
    public function test_score_is_calculated_on_create(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        // RR >= 2 (+25), risk 1% <= 2% (+15), notes (+10), invalidation (+10) = 60
        $plan = $this->makePlanViaService($user, $portfolio, [
            'entry_price' => 1.1000,
            'stop_loss' => 1.0900,
            'take_profit' => 1.1200,   // RR = 2.0
            'risk_percent' => 1.0,
            'notes' => 'Strong HTF structure.',
            'invalidation_reason' => 'Break below 1.0800.',
        ]);

        $this->assertSame(80, $plan->score);
    }

    /** Direction validation: bullish stop loss check */
    public function test_bullish_plan_stop_loss_must_be_below_entry(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $this->actingAs($user);

        $payload = $this->planPayload([
            'portfolio_id' => $portfolio->id,
            'bias' => 'bullish',
            'entry_price' => 1.1000,
            'stop_loss' => 1.1100, // Invalid (above entry)
            'take_profit' => 1.1200,
        ]);

        $response = $this->postJson(route('trade-plans.store'), $payload);
        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['stop_loss']);
    }

    /** Direction validation: bearish stop loss check */
    public function test_bearish_plan_stop_loss_must_be_above_entry(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $this->actingAs($user);

        $payload = $this->planPayload([
            'portfolio_id' => $portfolio->id,
            'bias' => 'bearish',
            'entry_price' => 1.1000,
            'stop_loss' => 1.0900, // Invalid (below entry)
            'take_profit' => 1.0800,
        ]);

        $response = $this->postJson(route('trade-plans.store'), $payload);
        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['stop_loss']);
    }

    /** Direction validation: neutral bias skips validation checks */
    public function test_neutral_plan_skips_directional_validation(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $this->actingAs($user);

        $payload = $this->planPayload([
            'portfolio_id' => $portfolio->id,
            'bias' => 'neutral',
            'entry_price' => 1.1000,
            'stop_loss' => 1.0900,
            'take_profit' => 1.1200,
        ]);

        $response = $this->postJson(route('trade-plans.store'), $payload);
        $response->assertCreated();
    }

    /** Planned status sets planned_at timestamp */
    public function test_creating_planned_plan_sets_planned_at_timestamp(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $this->actingAs($user);

        $payload = $this->planPayload([
            'portfolio_id' => $portfolio->id,
            'status' => 'planned',
        ]);

        $response = $this->postJson(route('trade-plans.store'), $payload);
        $response->assertCreated();
        $this->assertNotNull($response->json('planned_at'));
    }

    /** Updating planned status sets planned_at, transitioning back to draft clears it */
    public function test_transitioning_status_updates_planned_at_timestamp(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $plan = $this->makePlanViaService($user, $portfolio, ['status' => 'draft']);
        $this->assertNull($plan->planned_at);

        $this->actingAs($user);

        // Update to planned sets planned_at
        $response1 = $this->putJson(route('trade-plans.update', $plan), ['status' => 'planned']);
        $response1->assertOk();
        $this->assertNotNull($response1->json('planned_at'));

        // Update back to draft clears planned_at
        $response2 = $this->putJson(route('trade-plans.update', $plan), ['status' => 'draft']);
        $response2->assertOk();
        $this->assertNull($response2->json('planned_at'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Index / List
    // ─────────────────────────────────────────────────────────────────────────

    /** 6. User can list only their own trade plans */
    public function test_user_can_list_only_own_trade_plans(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $otherPortfolio = Portfolio::factory()->for($other)->create();

        $this->makePlanViaService($user, $portfolio);
        $this->makePlanViaService($other, $otherPortfolio);

        $this->actingAs($user);

        $response = $this->getJson(route('trade-plans.index'));

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame($user->id, $response->json('data.0.user_id'));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Show
    // ─────────────────────────────────────────────────────────────────────────

    /** 7. User can view own trade plan */
    public function test_user_can_view_own_trade_plan(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $plan = $this->makePlanViaService($user, $portfolio);

        $this->actingAs($user);

        $this->getJson(route('trade-plans.show', $plan))
            ->assertOk()
            ->assertJsonFragment(['id' => $plan->id]);
    }

    /** 8. User cannot view another user's trade plan */
    public function test_user_cannot_view_another_users_trade_plan(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $portfolio = Portfolio::factory()->for($other)->create();
        $plan = $this->makePlanViaService($other, $portfolio);

        $this->actingAs($user);

        $this->getJson(route('trade-plans.show', $plan))
            ->assertForbidden();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Update
    // ─────────────────────────────────────────────────────────────────────────

    /** 9. User can update own draft plan */
    public function test_user_can_update_own_draft_plan(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $plan = $this->makePlanViaService($user, $portfolio);

        $this->actingAs($user);

        $this->putJson(route('trade-plans.update', $plan), ['notes' => 'Updated notes.'])
            ->assertOk()
            ->assertJsonFragment(['notes' => 'Updated notes.']);
    }

    /** 10. User cannot update an executed plan */
    public function test_user_cannot_update_executed_plan(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $plan = $this->makePlanViaService($user, $portfolio);

        // Force executed status
        $plan->update(['status' => TradePlanStatus::EXECUTED, 'executed_at' => now()]);

        $this->actingAs($user);

        $this->putJson(route('trade-plans.update', $plan), ['notes' => 'Should not update.'])
            ->assertForbidden();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Cancel
    // ─────────────────────────────────────────────────────────────────────────

    /** 11. User can cancel own planned plan */
    public function test_user_can_cancel_own_planned_plan(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $plan = $this->makePlanViaService($user, $portfolio);
        $plan->update(['status' => TradePlanStatus::PLANNED]);

        $this->actingAs($user);

        $this->postJson(route('trade-plans.cancel', $plan))
            ->assertOk()
            ->assertJsonFragment(['status' => TradePlanStatus::CANCELLED->value]);

        $this->assertNotNull($plan->fresh()->cancelled_at);
    }

    /** 12. User cannot cancel another user's plan */
    public function test_user_cannot_cancel_another_users_plan(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $portfolio = Portfolio::factory()->for($other)->create();
        $plan = $this->makePlanViaService($other, $portfolio);

        $this->actingAs($user);

        $this->postJson(route('trade-plans.cancel', $plan))
            ->assertForbidden();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Delete
    // ─────────────────────────────────────────────────────────────────────────

    /** 13. User can delete own draft plan */
    public function test_user_can_delete_own_draft_plan(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $plan = $this->makePlanViaService($user, $portfolio);

        $this->actingAs($user);

        $this->deleteJson(route('trade-plans.destroy', $plan))
            ->assertNoContent();

        $this->assertSoftDeleted('trade_plans', ['id' => $plan->id]);
    }

    /** 14. User cannot delete an executed plan */
    public function test_user_cannot_delete_executed_plan(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $plan = $this->makePlanViaService($user, $portfolio);
        $plan->update(['status' => TradePlanStatus::EXECUTED, 'executed_at' => now()]);

        $this->actingAs($user);

        $this->deleteJson(route('trade-plans.destroy', $plan))
            ->assertForbidden();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Create a TradePlan via the service (not HTTP) for test setup.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function makePlanViaService(User $user, Portfolio $portfolio, array $overrides = []): TradePlan
    {
        $data = array_merge([
            'portfolio_id' => $portfolio->id,
            'symbol' => 'EURUSD',
            'bias' => TradePlanBias::BULLISH->value,
            'timeframe' => 'H1',
            'setup_type' => 'order_block',
            'entry_price' => 1.1000,
            'stop_loss' => 1.0950,
            'take_profit' => 1.1150,
            'risk_percent' => 1.5,
        ], $overrides);

        return app(TradePlanService::class)->create($data, $user);
    }

    /**
     * Default HTTP payload for store requests.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function planPayload(array $overrides = []): array
    {
        return array_merge([
            'symbol' => 'EURUSD',
            'bias' => TradePlanBias::BULLISH->value,
            'timeframe' => 'H1',
            'setup_type' => 'order_block',
            'entry_price' => 1.1000,
            'stop_loss' => 1.0950,
            'take_profit' => 1.1150,
            'risk_percent' => 1.5,
        ], $overrides);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Schema
    // ─────────────────────────────────────────────────────────────────────────

    private function createTestSchema(): void
    {
        Schema::dropIfExists('trade_plans');
        Schema::dropIfExists('trades');
        Schema::dropIfExists('portfolios');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token', 100)->nullable();
            $table->string('tier')->default('free');
            $table->timestamps();
        });

        Schema::create('portfolios', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_default')->default(false);
            $table->decimal('balance', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->decimal('equity', 15, 2)->default(0);
            $table->unsignedBigInteger('equity_last_updated_at')->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('connection_type')->default('manual');
            $table->string('broker_platform')->nullable();
            $table->string('meta_api_account_id')->nullable();
            $table->string('broker_server')->nullable();
            $table->string('connection_status')->default('disconnected');
            $table->timestamp('last_sync_at')->nullable();
            $table->string('webhook_token', 32)->nullable()->unique();
            $table->tinyInteger('broker_timezone')->default(0);
            $table->string('broker_timezone_mode')->default('fixed_offset');
            $table->tinyInteger('broker_timezone_offset')->default(0);
            $table->string('broker_timezone_label')->nullable();
            $table->json('broker_timezone_config')->nullable();
            $table->timestamps();
        });

        Schema::create('trades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->string('external_id')->nullable();
            $table->string('mt5_deal_ticket')->nullable();
            $table->string('symbol', 20);
            $table->string('type', 10);
            $table->decimal('volume', 15, 8);
            $table->decimal('entry_price', 15, 8);
            $table->decimal('sl', 18, 8)->nullable();
            $table->decimal('tp', 18, 8)->nullable();
            $table->decimal('exit_price', 15, 8)->nullable();
            $table->string('status', 10)->default('open');
            $table->decimal('profit_loss', 15, 2)->nullable();
            $table->decimal('swap', 15, 2)->nullable()->default(0);
            $table->decimal('commission', 15, 2)->nullable()->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->softDeletes();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('trade_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trade_id')->nullable()->constrained()->nullOnDelete();
            $table->string('symbol', 20);
            $table->string('bias', 20);
            $table->string('market_bias', 20)->nullable();
            $table->json('bias_reasons')->nullable();
            $table->string('timeframe', 10);
            $table->string('setup_type', 50);
            $table->string('htf_type', 30)->nullable();
            $table->text('htf_note')->nullable();
            $table->string('ltf_type', 30)->nullable();
            $table->text('ltf_note')->nullable();
            $table->decimal('entry_price', 18, 8);
            $table->decimal('stop_loss', 18, 8);
            $table->decimal('take_profit', 18, 8);
            $table->decimal('support_level', 18, 8)->nullable();
            $table->decimal('resistance_level', 18, 8)->nullable();
            $table->decimal('supply_zone', 18, 8)->nullable();
            $table->decimal('demand_zone', 18, 8)->nullable();
            $table->decimal('liquidity_zone', 18, 8)->nullable();
            $table->text('key_levels_note')->nullable();
            $table->string('entry_trigger', 50)->nullable();
            $table->json('entry_trigger_json')->nullable();
            $table->decimal('risk_percent', 5, 2);
            $table->decimal('risk_amount', 15, 2)->nullable();
            $table->decimal('lot_size', 15, 8)->nullable();
            $table->decimal('rr_ratio', 8, 2)->nullable();
            $table->unsignedTinyInteger('score')->default(0);
            $table->unsignedTinyInteger('confidence')->nullable();
            $table->string('emotion_reason', 30)->nullable();
            $table->unsignedTinyInteger('planning_score')->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->text('invalidation_reason')->nullable();
            $table->text('invalidation_rule')->nullable();
            $table->timestamp('planned_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('watch_until')->nullable();
            $table->timestamp('invalidated_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['user_id', 'planning_score']);
        });
    }
}
