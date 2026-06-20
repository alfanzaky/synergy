<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SyncControllerTest extends TestCase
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
    // Token security
    // ──────────────────────────────────────────────────────────

    public function test_sync_index_does_not_expose_webhook_token_in_portfolio_props(): void
    {
        $user = User::factory()->create();
        // UserObserver creates default portfolio; update it to connected type
        $portfolio = $user->portfolios()->first();
        $portfolio->update([
            'connection_type' => 'broker',
            'webhook_token' => 'super-secret-token-abc',
            'is_default' => true,
        ]);

        $response = $this->actingAs($user)->get(route('sync.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Sync/Index')
            ->missing('portfolio.webhook_token') // token must NOT be in props at all
        );
    }

    public function test_sync_index_provides_reveal_token_url_in_props(): void
    {
        $user = User::factory()->create();
        $portfolio = $user->portfolios()->first();
        $portfolio->update(['is_default' => true]);

        $response = $this->actingAs($user)->get(route('sync.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Sync/Index')
            ->has('revealTokenUrl')
        );
    }

    public function test_sync_index_does_not_provide_reveal_token_url_without_portfolio(): void
    {
        $user = User::factory()->create();
        Portfolio::where('user_id', $user->id)->delete();

        $response = $this->actingAs($user)->get(route('sync.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Sync/Index')
            ->where('portfolio', null)
            ->missing('revealTokenUrl')
        );
    }

    public function test_sync_index_renders_for_authenticated_user_without_portfolio(): void
    {
        $user = User::factory()->create();
        // Remove the observer-created default portfolio
        Portfolio::where('user_id', $user->id)->delete();

        $response = $this->actingAs($user)->get(route('sync.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Sync/Index')
            ->where('portfolio', null)
            ->where('emptyState.title', 'Create a portfolio before connecting MT5.')
            ->where('emptyState.createPortfolioUrl', route('portfolios.create'))
        );
    }

    public function test_sync_index_provides_live_and_import_endpoint_metadata(): void
    {
        $user = User::factory()->create();
        $portfolio = $user->portfolios()->first();
        $portfolio->update(['is_default' => true]);

        $response = $this->actingAs($user)->get(route('sync.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Sync/Index')
            ->where('liveSyncUrl', config('app.url').'/webhook/mt5')
            ->where('importUrl', config('app.url').'/webhook/mt5/import')
            ->where('connectionModes.bootstrap.label', 'Account Bootstrap Sync')
            ->where('connectionModes.bootstrap.endpoint', config('app.url').'/webhook/mt5')
            ->where('connectionModes.live.endpoint', config('app.url').'/webhook/mt5')
            ->where('connectionModes.live.label', 'Live Incremental Sync')
            ->where('connectionModes.symbol_specs.label', 'Symbol Specs Sync')
            ->where('connectionModes.symbol_specs.endpoint', config('app.url').'/webhook/mt5')
            ->where('connectionModes.symbol_specs.helper', 'Symbol specs are lazy/on-demand and are not part of account bootstrap.')
            ->where('connectionModes.legacy_import.endpoint', config('app.url').'/webhook/mt5/import')
            ->where('connectionModes.legacy_import.helper', 'The current UltraSync package uses the EA bootstrap flow, not a separate HistoryImport script.')
            ->where('mt5Downloads.package_url', asset('downloads/mt5/ultrasync-v2.zip'))
            ->where('mt5Downloads.ea_file_name', 'webhookdata_v2_optimized.mq5')
            ->where('mt5Downloads.include_folder', 'Include/ultrade')
            ->where('mt5Downloads.readme_url', route('sync.readme', ['portfolio_id' => $portfolio->id]))
            ->where('mt5Downloads.raw_readme_url', asset('downloads/mt5/ultrasync-v2/README.md'))
            ->where('mt5Downloads.package_name', 'ultrasync-v2.zip')
            ->where('mt5Downloads.wine_installer_name', 'install-ultrasync-wine.sh')
            ->where('mt5Downloads.wine_installer_available', true)
        );
    }

    public function test_ultrasync_package_source_files_exist(): void
    {
        $packageRoot = public_path('downloads/mt5/ultrasync-v2');

        $this->assertFileExists($packageRoot.'/install-ultrasync-wine.sh');
        $this->assertFileIsReadable($packageRoot.'/install-ultrasync-wine.sh');
        $this->assertTrue(is_executable($packageRoot.'/install-ultrasync-wine.sh'));
        $this->assertFileExists($packageRoot.'/README.md');
        $this->assertFileExists($packageRoot.'/webhookdata_v2_optimized.mq5');
        $this->assertDirectoryExists($packageRoot.'/Include/ultrade');
    }

    public function test_sync_readme_page_renders_package_readme_in_app(): void
    {
        $user = User::factory()->create();
        $portfolio = $user->portfolios()->first();
        $portfolio->update(['name' => 'UltraSync Account', 'is_default' => true]);

        $response = $this->actingAs($user)->get(route('sync.readme', ['portfolio_id' => $portfolio->id]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Sync/Readme')
            ->where('portfolio.id', $portfolio->id)
            ->where('portfolio.name', 'UltraSync Account')
            ->where('downloadUrl', asset('downloads/mt5/ultrasync-v2.zip'))
            ->where('rawReadmeUrl', asset('downloads/mt5/ultrasync-v2/README.md'))
            ->where('syncUrl', route('sync.index', ['portfolio_id' => $portfolio->id]))
            ->where('readme', fn (string $readme) => str_contains($readme, 'UltraSync v2')
                && str_contains($readme, 'MT5 Connection Center'))
        );
    }

    public function test_sync_readme_rejects_selected_portfolio_owned_by_another_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $otherPortfolio = $other->portfolios()->first();

        $this->actingAs($user)
            ->get(route('sync.readme', ['portfolio_id' => $otherPortfolio->id]))
            ->assertNotFound();
    }

    public function test_sync_index_provides_diagnostics_link(): void
    {
        $user = User::factory()->create();
        $portfolio = $user->portfolios()->first();
        $portfolio->update(['is_default' => true]);

        $response = $this->actingAs($user)->get(route('sync.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Sync/Index')
            ->where('diagnosticsUrl', route('sync.diagnostics', ['portfolio_id' => $portfolio->id]))
        );
    }

    public function test_sync_index_can_load_selected_portfolio_from_query_string(): void
    {
        $user = User::factory()->create();
        $user->portfolios()->update(['is_default' => false]);
        $defaultPortfolio = Portfolio::factory()->for($user)->create(['name' => 'Default MT5', 'is_default' => true]);
        $selectedPortfolio = Portfolio::factory()->for($user)->create(['name' => 'Challenge Account', 'is_default' => false]);

        $response = $this->actingAs($user)->get(route('sync.index', ['portfolio_id' => $selectedPortfolio->id]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Sync/Index')
            ->where('portfolio.id', $selectedPortfolio->id)
            ->where('portfolio.name', 'Challenge Account')
            ->where('diagnosticsUrl', route('sync.diagnostics', ['portfolio_id' => $selectedPortfolio->id]))
        );
    }

    public function test_sync_index_rejects_selected_portfolio_owned_by_another_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $otherPortfolio = $other->portfolios()->first();

        $this->actingAs($user)
            ->get(route('sync.index', ['portfolio_id' => $otherPortfolio->id]))
            ->assertNotFound();
    }

    public function test_sync_index_redirects_unauthenticated_users(): void
    {
        $this->get(route('sync.index'))->assertRedirect(route('login'));
    }

    // ──────────────────────────────────────────────────────────
    // syncDebug gate (Item G)
    // ──────────────────────────────────────────────────────────

    public function test_sync_debug_returns_403_in_production_environment(): void
    {
        $user = User::factory()->create();

        // Simulate production environment
        app()->detectEnvironment(fn () => 'production');

        $response = $this->actingAs($user)->get(route('portfolios.sync-debug'));
        $response->assertForbidden();

        // Restore local env for other tests
        app()->detectEnvironment(fn () => 'testing');
    }

    public function test_sync_debug_is_accessible_in_local_environment(): void
    {
        $user = User::factory()->create();

        // Ensure local environment
        app()->detectEnvironment(fn () => 'local');

        $response = $this->actingAs($user)->get(route('portfolios.sync-debug'));
        // Should return 200 (even if payload is null, returns json null)
        $response->assertOk();

        app()->detectEnvironment(fn () => 'testing');
    }

    // ──────────────────────────────────────────────────────────
    // schema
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
            $table->string('external_id')->nullable()->unique();
            $table->string('type');
            $table->decimal('amount', 15, 2);
            $table->string('comment')->nullable();
            $table->timestamp('transacted_at')->nullable();
            $table->timestamps();
        });
    }
}
