<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\RiskProfile;
use App\Models\SymbolSpec;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * RiskProfileApiTest
 *
 * Feature tests for the Risk Management API — Phase 1 backend.
 *
 * Uses an in-memory SQLite schema identical to the project convention
 * (same approach as TradePlanTest).
 */
class RiskProfileApiTest extends TestCase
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
    // Risk Profile CRUD
    // ─────────────────────────────────────────────────────────────────────────

    public function test_user_can_create_risk_profile(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        $this->actingAs($user);

        $response = $this->postJson(route('risk.profiles.store'), [
            'portfolio_id'           => $portfolio->id,
            'name'                   => 'Conservative',
            'risk_per_trade_percent' => 0.5,
            'max_daily_loss_percent' => 2.0,
            'min_risk_reward_ratio'  => 2.5,
            'require_stop_loss'      => true,
        ]);

        $response->assertCreated();
        $response->assertJsonFragment([
            'name'                   => 'Conservative',
            'risk_per_trade_percent' => '0.50',
            'min_risk_reward_ratio'  => '2.50',
        ]);

        $this->assertDatabaseHas('risk_profiles', [
            'user_id'      => $user->id,
            'portfolio_id' => $portfolio->id,
            'name'         => 'Conservative',
        ]);
    }

    public function test_user_cannot_create_profile_for_another_users_portfolio(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $otherPortfolio = Portfolio::factory()->for($other)->create();

        $this->actingAs($user);

        $response = $this->postJson(route('risk.profiles.store'), [
            'portfolio_id'           => $otherPortfolio->id,
            'risk_per_trade_percent' => 1.0,
        ]);

        $response->assertUnprocessable();
        $this->assertDatabaseMissing('risk_profiles', ['portfolio_id' => $otherPortfolio->id]);
    }

    public function test_user_can_list_own_profiles(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $otherPortfolio = Portfolio::factory()->for($other)->create();

        RiskProfile::create([
            'user_id'      => $user->id,
            'portfolio_id' => $portfolio->id,
            'name'         => 'Mine',
        ]);
        RiskProfile::create([
            'user_id'      => $other->id,
            'portfolio_id' => $otherPortfolio->id,
            'name'         => 'Not mine',
        ]);

        $this->actingAs($user);

        $response = $this->getJson(route('risk.profiles.index'));

        $response->assertOk();
        $this->assertCount(1, $response->json());
        $this->assertSame('Mine', $response->json('0.name'));
    }

    public function test_user_can_filter_profiles_by_portfolio(): void
    {
        $user = User::factory()->create();
        $portfolio1 = Portfolio::factory()->for($user)->create();
        $portfolio2 = Portfolio::factory()->for($user)->create();

        RiskProfile::create([
            'user_id' => $user->id, 'portfolio_id' => $portfolio1->id, 'name' => 'P1',
        ]);
        RiskProfile::create([
            'user_id' => $user->id, 'portfolio_id' => $portfolio2->id, 'name' => 'P2',
        ]);

        $this->actingAs($user);

        $response = $this->getJson(route('risk.profiles.index', ['portfolio_id' => $portfolio1->id]));

        $response->assertOk();
        $this->assertCount(1, $response->json());
        $this->assertSame('P1', $response->json('0.name'));
    }

    public function test_user_can_view_own_profile(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        $profile = RiskProfile::create([
            'user_id'      => $user->id,
            'portfolio_id' => $portfolio->id,
            'name'         => 'Test',
        ]);

        $this->actingAs($user);

        $this->getJson(route('risk.profiles.show', $profile))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Test']);
    }

    public function test_user_cannot_view_another_users_profile(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $portfolio = Portfolio::factory()->for($other)->create();

        $profile = RiskProfile::create([
            'user_id'      => $other->id,
            'portfolio_id' => $portfolio->id,
            'name'         => 'Secret',
        ]);

        $this->actingAs($user);

        $this->getJson(route('risk.profiles.show', $profile))
            ->assertForbidden();
    }

    public function test_user_can_update_own_profile(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        $profile = RiskProfile::create([
            'user_id'      => $user->id,
            'portfolio_id' => $portfolio->id,
            'name'         => 'Old Name',
        ]);

        $this->actingAs($user);

        $this->putJson(route('risk.profiles.update', $profile), [
            'name'                   => 'New Name',
            'risk_per_trade_percent' => 2.0,
        ])
            ->assertOk()
            ->assertJsonFragment([
                'name'                   => 'New Name',
                'risk_per_trade_percent' => '2.00',
            ]);
    }

    public function test_user_can_delete_own_profile(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        $profile = RiskProfile::create([
            'user_id'      => $user->id,
            'portfolio_id' => $portfolio->id,
        ]);

        $this->actingAs($user);

        $this->deleteJson(route('risk.profiles.destroy', $profile))
            ->assertNoContent();

        $this->assertDatabaseMissing('risk_profiles', ['id' => $profile->id]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Calculator
    // ─────────────────────────────────────────────────────────────────────────

    public function test_calculate_endpoint_returns_correct_shape(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create(['balance' => 10000.00]);

        // Create a symbol spec for resolution
        SymbolSpec::create([
            'portfolio_id'     => $portfolio->id,
            'portfolio_scope'  => $portfolio->id,
            'symbol_original'  => 'EURUSD',
            'symbol_key'       => 'eurusd',
            'canonical_symbol' => 'EURUSD',
            'contract_size'    => 100000,
            'tick_size'        => 0.00001,
            'tick_value'       => 1.0,
            'volume_min'       => 0.01,
            'volume_max'       => 100.0,
            'volume_step'      => 0.01,
            'source'           => 'mt5',
        ]);

        $this->actingAs($user);

        $response = $this->postJson(route('risk.calculate'), [
            'portfolio_id' => $portfolio->id,
            'symbol'       => 'EURUSD',
            'direction'    => 'buy',
            'entry_price'  => 1.10000,
            'stop_loss'    => 1.09500,
            'take_profit'  => 1.11500,
            'risk_mode'    => 'percent',
            'risk_value'   => 1.0,
        ]);

        $response->assertOk();
        $response->assertJsonStructure([
            'symbol',
            'broker_symbol',
            'direction',
            'entry_price',
            'stop_loss',
            'take_profit',
            'risk_mode',
            'risk_value',
            'risk_amount',
            'stop_distance',
            'recommended_volume',
            'normalized_volume',
            'potential_loss',
            'potential_profit',
            'risk_reward_ratio',
            'status',
            'warnings',
            'symbol_spec_snapshot',
            'price_snapshot',
        ]);

        // Status should be safe (RR = 3.0, above default 2.0 threshold)
        $this->assertSame('safe', $response->json('status'));
        $this->assertNotNull($response->json('normalized_volume'));
        $this->assertNotNull($response->json('risk_reward_ratio'));
    }

    public function test_calculate_without_spec_returns_caution(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create(['balance' => 10000.00]);

        $this->actingAs($user);

        $response = $this->postJson(route('risk.calculate'), [
            'portfolio_id' => $portfolio->id,
            'symbol'       => 'UNKNOWNSYMBOL',
            'direction'    => 'buy',
            'entry_price'  => 1.10000,
            'stop_loss'    => 1.09500,
            'risk_mode'    => 'percent',
            'risk_value'   => 1.0,
        ]);

        $response->assertOk();
        $this->assertSame('caution', $response->json('status'));
        $this->assertNotEmpty($response->json('warnings'));
    }

    public function test_calculate_without_sl_when_required_returns_blocked(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create(['balance' => 10000.00]);

        // Create active risk profile that requires SL
        RiskProfile::create([
            'user_id'          => $user->id,
            'portfolio_id'     => $portfolio->id,
            'require_stop_loss'=> true,
            'is_active'        => true,
        ]);

        $this->actingAs($user);

        $response = $this->postJson(route('risk.calculate'), [
            'portfolio_id' => $portfolio->id,
            'symbol'       => 'EURUSD',
            'direction'    => 'buy',
            'entry_price'  => 1.10000,
            'risk_mode'    => 'percent',
            'risk_value'   => 1.0,
        ]);

        $response->assertOk();
        $this->assertSame('blocked', $response->json('status'));
    }

    public function test_calculate_with_persist_saves_to_database(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create(['balance' => 10000.00]);

        SymbolSpec::create([
            'portfolio_id'     => $portfolio->id,
            'portfolio_scope'  => $portfolio->id,
            'symbol_original'  => 'XAUUSD',
            'symbol_key'       => 'xauusd',
            'canonical_symbol' => 'XAUUSD',
            'contract_size'    => 100,
            'tick_size'        => 0.01,
            'tick_value'       => 1.0,
            'volume_min'       => 0.01,
            'volume_max'       => 100.0,
            'volume_step'      => 0.01,
            'source'           => 'mt5',
        ]);

        $this->actingAs($user);

        $response = $this->postJson(route('risk.calculate'), [
            'portfolio_id' => $portfolio->id,
            'symbol'       => 'XAUUSD',
            'direction'    => 'sell',
            'entry_price'  => 2350.00,
            'stop_loss'    => 2360.00,
            'take_profit'  => 2330.00,
            'risk_mode'    => 'fixed',
            'risk_value'   => 200.00,
            'persist'      => true,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('risk_calculations', [
            'user_id'      => $user->id,
            'portfolio_id' => $portfolio->id,
            'symbol'       => 'XAUUSD',
            'direction'    => 'sell',
        ]);
    }

    public function test_calculate_validates_direction_enum(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        $this->actingAs($user);

        $response = $this->postJson(route('risk.calculate'), [
            'portfolio_id' => $portfolio->id,
            'symbol'       => 'EURUSD',
            'direction'    => 'invalid',
            'entry_price'  => 1.10000,
            'risk_mode'    => 'percent',
            'risk_value'   => 1.0,
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['direction']);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Schema
    // ─────────────────────────────────────────────────────────────────────────


    public function test_active_profile_endpoints(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        $this->actingAs($user);

        // GET should create default
        $response = $this->getJson(route('risk.profile.active', ['portfolio_id' => $portfolio->id]));
        $response->assertOk();
        $this->assertSame('Default Profile', $response->json('name'));
        $this->assertSame('1.00', $response->json('risk_per_trade_percent'));
        $profileId = $response->json('id');

        // PATCH should update
        $response = $this->patchJson(route('risk.profile.updateActive'), [
            'portfolio_id' => $portfolio->id,
            'name' => 'Updated Profile',
        ]);
        $response->assertOk();
        $this->assertSame('Updated Profile', $response->json('name'));
        $this->assertSame($profileId, $response->json('id'));
    }

    public function test_active_profile_deactivates_others(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();
        
        $profile1 = RiskProfile::create([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'is_active' => true,
        ]);

        $profile2 = RiskProfile::create([
            'user_id' => $user->id,
            'portfolio_id' => $portfolio->id,
            'is_active' => false,
        ]);

        $this->actingAs($user);

        // Updating profile2 to active should deactivate profile1
        $this->putJson(route('risk.profiles.update', $profile2), [
            'is_active' => true,
        ])->assertOk();

        $this->assertFalse($profile1->fresh()->is_active);
        $this->assertTrue($profile2->fresh()->is_active);
    }

    public function test_calculate_wrong_side_sl_is_blocked(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create(['balance' => 10000.00]);
        $this->actingAs($user);

        $response = $this->postJson(route('risk.calculate'), [
            'portfolio_id' => $portfolio->id,
            'symbol'       => 'EURUSD',
            'direction'    => 'buy',
            'entry_price'  => 1.10000,
            'stop_loss'    => 1.15000, // Above entry, wrong for buy
            'risk_mode'    => 'percent',
            'risk_value'   => 1.0,
        ]);
        $response->assertOk();
        $this->assertSame('blocked', $response->json('status'));
    }

    public function test_calculate_zero_stop_distance_is_blocked(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create(['balance' => 10000.00]);
        $this->actingAs($user);

        $response = $this->postJson(route('risk.calculate'), [
            'portfolio_id' => $portfolio->id,
            'symbol'       => 'EURUSD',
            'direction'    => 'buy',
            'entry_price'  => 1.10000,
            'stop_loss'    => 1.10000,
            'risk_mode'    => 'percent',
            'risk_value'   => 1.0,
        ]);
        $response->assertOk();
        $this->assertSame('blocked', $response->json('status'));
    }

    public function test_calculate_incomplete_spec_falls_back_to_contract_size(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create(['balance' => 10000.00]);
        
        SymbolSpec::create([
            'portfolio_id'     => $portfolio->id,
            'portfolio_scope'  => $portfolio->id,
            'symbol_original'  => 'EURUSD',
            'symbol_key'       => 'eurusd',
            'canonical_symbol' => 'EURUSD',
            'contract_size'    => 100000,
            'tick_size'        => 0, // Missing
            'tick_value'       => 0, // Missing
            'source'           => 'mt5',
        ]);

        $this->actingAs($user);

        $response = $this->postJson(route('risk.calculate'), [
            'portfolio_id' => $portfolio->id,
            'symbol'       => 'EURUSD',
            'direction'    => 'buy',
            'entry_price'  => 1.10000,
            'stop_loss'    => 1.09500, // 0.005 distance
            'risk_mode'    => 'fixed',
            'risk_value'   => 50.0, // Risk 50. Loss per vol = 0.005 * 100000 = 500. Vol = 50 / 500 = 0.1
        ]);
        
        $response->assertOk();
        $this->assertSame('caution', $response->json('status'));
        $this->assertEquals(0.1, $response->json('normalized_volume'));
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('risk_calculations');
        Schema::dropIfExists('risk_profiles');
        Schema::dropIfExists('symbol_specs');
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

        Schema::create('symbol_specs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('portfolio_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('portfolio_scope')->default(0);
            $table->string('symbol_original', 50);
            $table->string('symbol_key', 50)->index();
            $table->string('canonical_symbol', 50)->index();
            $table->decimal('contract_size', 20, 8);
            $table->decimal('tick_size', 20, 8);
            $table->decimal('tick_value', 20, 8);
            $table->decimal('volume_min', 20, 8)->nullable();
            $table->decimal('volume_max', 20, 8)->nullable();
            $table->decimal('volume_step', 20, 8)->nullable();
            $table->decimal('point', 20, 8)->nullable();
            $table->integer('digits')->nullable();
            $table->string('profit_currency', 10)->nullable();
            $table->string('base_currency', 10)->nullable();
            $table->string('quote_currency', 10)->nullable();
            $table->string('source', 20)->default('manual');
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('risk_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100)->nullable();
            $table->decimal('risk_per_trade_percent', 5, 2)->default(1.00);
            $table->decimal('max_daily_loss_percent', 5, 2)->default(3.00);
            $table->decimal('max_weekly_loss_percent', 5, 2)->default(6.00);
            $table->decimal('max_open_risk_percent', 5, 2)->default(5.00);
            $table->unsignedInteger('max_trades_per_day')->nullable()->default(3);
            $table->decimal('min_risk_reward_ratio', 5, 2)->default(2.00);
            $table->boolean('require_stop_loss')->default(true);
            $table->unsignedInteger('cooldown_after_losses')->nullable()->default(2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('risk_calculations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->string('symbol', 50);
            $table->string('broker_symbol', 50)->nullable();
            $table->string('direction', 10);
            $table->decimal('entry_price', 18, 8);
            $table->decimal('stop_loss', 18, 8)->nullable();
            $table->decimal('take_profit', 18, 8)->nullable();
            $table->string('risk_mode', 10);
            $table->decimal('risk_value', 15, 2);
            $table->decimal('risk_amount', 15, 2)->nullable();
            $table->decimal('stop_distance', 18, 8)->nullable();
            $table->decimal('recommended_volume', 15, 8)->nullable();
            $table->decimal('normalized_volume', 15, 8)->nullable();
            $table->decimal('potential_loss', 15, 2)->nullable();
            $table->decimal('potential_profit', 15, 2)->nullable();
            $table->decimal('risk_reward_ratio', 8, 2)->nullable();
            $table->string('status', 20);
            $table->json('warnings')->nullable();
            $table->json('symbol_spec_snapshot')->nullable();
            $table->json('price_snapshot')->nullable();
            $table->timestamps();
        });
    }
}
