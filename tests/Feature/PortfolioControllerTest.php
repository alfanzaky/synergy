<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PortfolioControllerTest extends TestCase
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

    // ──────────────────────────────────────────────────────────
    // INDEX
    // ──────────────────────────────────────────────────────────

    public function test_index_shows_only_authenticated_users_portfolios(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        // UserObserver auto-creates 1 default portfolio per user.
        // Create one additional portfolio for $user — total 2 for $user.
        $extraPortfolio = Portfolio::factory()->for($user)->create(['name' => 'Extra']);

        $response = $this->actingAs($user)->get(route('portfolios.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio/Index')
            ->has('portfolios', 2) // 1 observer-created + 1 manually created
        );
    }

    public function test_index_redirects_unauthenticated_users(): void
    {
        $this->get(route('portfolios.index'))->assertRedirect(route('login'));
    }

    // ──────────────────────────────────────────────────────────
    // STORE
    // ──────────────────────────────────────────────────────────

    public function test_store_creates_portfolio_with_valid_data(): void
    {
        $user = User::factory()->create(['tier' => 'pro']);

        $response = $this->actingAs($user)->post(route('portfolios.store'), [
            'name' => 'Forex Account',
            'currency' => 'USD',
            'initial_balance' => 5000,
            'broker_timezone' => 2,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('portfolios', [
            'user_id' => $user->id,
            'name' => 'Forex Account',
            'currency' => 'USD',
        ]);
    }

    public function test_store_rejects_creation_when_free_tier_limit_reached(): void
    {
        $user = User::factory()->create(['tier' => 'free']);
        // UserObserver already created 1 portfolio. Add 2 more to hit the cap of 3.
        Portfolio::factory()->for($user)->count(2)->create();

        $response = $this->actingAs($user)->post(route('portfolios.store'), [
            'name' => 'One Too Many',
            'currency' => 'USD',
            'initial_balance' => 1000,
            'broker_timezone' => 0,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        // Still 3 portfolios — the 4th was rejected
        $this->assertDatabaseCount('portfolios', 3);
    }

    // ──────────────────────────────────────────────────────────
    // SHOW
    // ──────────────────────────────────────────────────────────

    public function test_show_displays_own_portfolio(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        $response = $this->actingAs($user)->get(route('portfolios.show', $portfolio));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio/Show')
            ->where('portfolio.id', $portfolio->id)
            ->where('brokerTimeObservation.available', false)
            ->where('brokerTimeObservation.status', 'unknown')
        );
    }

    public function test_show_provides_mt5_overview_links_for_selected_portfolio(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create([
            'name' => 'Funded Account',
            'meta_api_account_id' => '12345678',
            'connection_status' => 'connected',
        ]);

        $response = $this->actingAs($user)->get(route('portfolios.show', $portfolio));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio/Show')
            ->where('mt5Overview.portfolio_name', 'Funded Account')
            ->where('mt5Overview.account_number', '12345678')
            ->where('mt5Overview.connection_status', 'connected')
            ->where('mt5Overview.sync_center_url', route('sync.index', ['portfolio_id' => $portfolio->id]))
            ->where('mt5Overview.diagnostics_url', route('sync.diagnostics', ['portfolio_id' => $portfolio->id]))
            ->where('mt5Overview.balance_ledger_url', route('balance-ledger.index', ['portfolio_id' => $portfolio->id]))
        );
    }

    public function test_show_no_longer_exposes_old_mt5_setup_wizard_props(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        $response = $this->actingAs($user)->get(route('portfolios.show', $portfolio));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Portfolio/Show')
            ->missing('importUrl')
            ->missing('hasSyncedBefore')
        );
    }

    public function test_show_returns_403_for_another_users_portfolio(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $portfolio = Portfolio::factory()->for($owner)->create();

        $this->actingAs($intruder)
            ->get(route('portfolios.show', $portfolio))
            ->assertForbidden();
    }

    // ──────────────────────────────────────────────────────────
    // UPDATE
    // ──────────────────────────────────────────────────────────

    public function test_update_modifies_own_portfolio(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create(['name' => 'Old Name']);

        $response = $this->actingAs($user)->put(route('portfolios.update', $portfolio), [
            'name' => 'New Name',
            'currency' => 'EUR',
            'broker_timezone' => 3,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('portfolios', [
            'id' => $portfolio->id,
            'name' => 'New Name',
            'currency' => 'EUR',
        ]);
    }

    public function test_update_returns_403_for_another_users_portfolio(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $portfolio = Portfolio::factory()->for($owner)->create(['name' => 'Owners Portfolio']);

        $response = $this->actingAs($intruder)->put(route('portfolios.update', $portfolio), [
            'name' => 'Hijacked Name',
            'currency' => 'USD',
            'broker_timezone' => 0,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('portfolios', [
            'id' => $portfolio->id,
            'name' => 'Owners Portfolio',
        ]);
    }

    // ──────────────────────────────────────────────────────────
    // SWITCH
    // ──────────────────────────────────────────────────────────

    public function test_switch_changes_active_portfolio_for_owner(): void
    {
        $user = User::factory()->create();
        $portfolioA = Portfolio::factory()->for($user)->create(['is_default' => true]);
        $portfolioB = Portfolio::factory()->for($user)->create(['is_default' => false]);

        $response = $this->actingAs($user)->post(route('portfolios.switch'), [
            'portfolio_id' => $portfolioB->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('portfolios', ['id' => $portfolioB->id, 'is_default' => true]);
        $this->assertDatabaseHas('portfolios', ['id' => $portfolioA->id, 'is_default' => false]);
    }

    public function test_switch_rejects_another_users_portfolio_with_validation_error(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $ownersPortfolio = Portfolio::factory()->for($owner)->create(['is_default' => true]);

        $response = $this->actingAs($intruder)
            ->from(route('dashboard'))
            ->post(route('portfolios.switch'), [
                'portfolio_id' => $ownersPortfolio->id,
            ]);

        $response->assertSessionHasErrors(['portfolio_id']);
        // Owner's default status must be unchanged
        $this->assertDatabaseHas('portfolios', ['id' => $ownersPortfolio->id, 'is_default' => true]);
    }

    // ──────────────────────────────────────────────────────────
    // REVEAL TOKEN
    // ──────────────────────────────────────────────────────────

    public function test_reveal_token_returns_token_for_own_portfolio(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::factory()->for($user)->create();

        $response = $this->actingAs($user)->post(route('portfolios.reveal-token', $portfolio));

        $response->assertOk();
        $response->assertJsonStructure(['webhook_token']);
    }

    public function test_reveal_token_returns_403_for_another_users_portfolio(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $portfolio = Portfolio::factory()->for($owner)->create();

        $this->actingAs($intruder)
            ->post(route('portfolios.reveal-token', $portfolio))
            ->assertForbidden();
    }

    // ──────────────────────────────────────────────────────────
    // schema helpers
    // ──────────────────────────────────────────────────────────

    private function createTestSchema(): void
    {
        Schema::dropIfExists('portfolio_financial_snapshots');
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
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->boolean('is_default')->default(false);
            $table->decimal('balance', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->decimal('equity', 15, 2)->default(0);
            $table->unsignedBigInteger('equity_last_updated_at')->default(0);
            $table->string('currency', 3)->default('USD');
            $table->string('display_timezone')->default('Asia/Jakarta');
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

        Schema::create('portfolio_financial_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id');
            $table->decimal('balance', 15, 2);
            $table->decimal('credit', 15, 2)->default(0);
            $table->decimal('equity', 15, 2)->default(0);
            $table->unsignedBigInteger('timestamp');
            $table->string('source')->default('manual');
            $table->timestamps();
        });

        Schema::create('trades', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('portfolio_id');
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
        Schema::create('watchlists', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->timestamps();
        });
    }
}
