<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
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

    public function test_dashboard_redirects_unauthenticated_users(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_renders_with_existing_default_portfolio(): void
    {
        $user = User::factory()->create();
        // UserObserver auto-creates 1 default portfolio for this user.
        $portfolio = $user->portfolios()->where('is_default', true)->firstOrFail();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Dashboard')
            ->where('activePortfolio.id', $portfolio->id)
            ->has('summary')
        );
    }

    public function test_dashboard_uses_existing_portfolio_and_does_not_create_duplicate(): void
    {
        $user = User::factory()->create();
        // UserObserver already created 1 portfolio. Dashboard should not create another.
        $this->assertDatabaseCount('portfolios', 1);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        // Still exactly 1 portfolio — no duplicate auto-creation
        $this->assertDatabaseCount('portfolios', 1);
    }

    public function test_dashboard_sets_first_portfolio_as_default_when_none_is_marked(): void
    {
        $user = User::factory()->create();

        // Force all portfolios (including the observer-created one) to is_default=false
        Portfolio::where('user_id', $user->id)->update(['is_default' => false]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();

        // Exactly one portfolio must now be marked as default
        $this->assertEquals(1, Portfolio::where('user_id', $user->id)->where('is_default', true)->count());
    }

    public function test_dashboard_works_with_valid_portfolio_id_query_param(): void
    {
        $user = User::factory()->create();
        // UserObserver created 1 portfolio as default; create a second non-default
        $second = Portfolio::factory()->for($user)->create(['is_default' => false, 'name' => 'Second']);

        $response = $this->actingAs($user)->get(route('dashboard', ['portfolio_id' => $second->id]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Dashboard')
            ->where('activePortfolio.id', $second->id)
        );
    }

    public function test_dashboard_rejects_another_users_portfolio_id_with_validation_error(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $otherPortfolio = Portfolio::factory()->for($other)->create();

        $response = $this->actingAs($user)
            ->from(route('dashboard'))
            ->get(route('dashboard', ['portfolio_id' => $otherPortfolio->id]));

        // portfolio_id validation fails (scoped to user), so session has errors
        $response->assertSessionHasErrors(['portfolio_id']);
    }

    // ──────────────────────────────────────────────────────────
    // schema helpers
    // ──────────────────────────────────────────────────────────

    private function createTestSchema(): void
    {
        Schema::dropIfExists('portfolio_financial_snapshots');
        Schema::dropIfExists('broker_transactions');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('trades');
        Schema::dropIfExists('watchlists');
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

        Schema::create('watchlists', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name');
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

        Schema::create('journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('trade_id')->nullable();
            $table->string('title');
            $table->text('content')->nullable();
            $table->string('screenshot_path')->nullable();
            $table->date('entry_date')->nullable();
            $table->string('emotion')->nullable();
            $table->string('market_condition')->nullable();
            $table->string('type')->default('trade_review')->index();
            $table->string('setup_type')->nullable();
            $table->string('session')->nullable();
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
            $table->timestamps();
        });

        Schema::create('broker_transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('portfolio_id');
            $table->string('type');
            $table->decimal('amount', 15, 2);
            $table->string('comment')->nullable();
            $table->timestamp('transacted_at')->nullable();
            $table->timestamps();
        });
    }
}
