<?php

namespace Tests\Feature\Webhook;

use App\Events\MT5DataStreamed;
use App\Jobs\SyncMT5DataJob;
use App\Models\Mt5RawEvent;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MetaTraderWebhookControllerTest extends TestCase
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

    public function test_missing_webhook_token_is_rejected(): void
    {
        Queue::fake();

        $response = $this->postJson(route('webhook.mt5'), [
            'account' => ['balance' => 1000],
        ]);

        $response->assertStatus(401)
            ->assertJson(['error' => 'No token provided']);

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('mt5_raw_events', 0);
    }

    public function test_invalid_webhook_token_is_rejected(): void
    {
        Queue::fake();

        $response = $this->postJson(route('webhook.mt5'), [
            'broker_sequence' => 7,
            'account' => ['balance' => 1000],
        ], [
            'X-Webhook-Token' => 'invalid-webhook-token',
        ]);

        $response->assertStatus(401)
            ->assertJson(['error' => 'Invalid token']);

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('mt5_raw_events', 0);
    }

    public function test_valid_webhook_token_is_accepted_and_dispatches_sync_job(): void
    {
        Queue::fake();

        $portfolio = $this->makePortfolio('valid-webhook-token-12345678901234');

        $response = $this->postJson(route('webhook.mt5'), [
            'broker_sequence' => 11,
            'event_type' => 'sync',
            'broker_timestamp_ms' => 1715760000123,
            'account' => ['balance' => 5000.25],
        ], [
            'X-Webhook-Token' => $portfolio->webhook_token,
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'queued' => true,
            ])
            ->assertJsonStructure(['payload_id']);

        $payloadId = $response->json('payload_id');

        Queue::assertPushed(SyncMT5DataJob::class, function (SyncMT5DataJob $job) use ($portfolio, $payloadId) {
            return $job->portfolioId === $portfolio->id
                && $job->payloadId === $payloadId;
        });
    }

    public function test_valid_webhook_updates_portfolio_last_sync_at_and_persists_raw_event(): void
    {
        Queue::fake();

        $portfolio = $this->makePortfolio('persist-webhook-token-123456789012');

        $response = $this->postJson(route('webhook.mt5'), [
            'broker_sequence' => 17,
            'event_type' => 'sync',
            'broker_timestamp_ms' => 1715761111222,
            'account' => ['balance' => 2500.75],
        ], [
            'X-Webhook-Token' => $portfolio->webhook_token,
        ]);

        $response->assertOk();

        $portfolio->refresh();

        $this->assertNotNull($portfolio->last_sync_at);
        $this->assertDatabaseHas('mt5_raw_events', [
            'portfolio_id' => $portfolio->id,
            'broker_sequence' => 17,
            'event_type' => 'sync',
            'broker_timestamp_ms' => 1715761111222,
        ]);

        $rawEvent = Mt5RawEvent::query()->where('portfolio_id', $portfolio->id)->firstOrFail();

        $this->assertSame(2500.75, $rawEvent->payload['account']['balance']);
    }

    public function test_valid_webhook_writes_unique_main_and_latest_payload_cache_keys(): void
    {
        Queue::fake();

        $portfolio = $this->makePortfolio('cache-webhook-token-12345678901234');

        $payload = [
            'broker_sequence' => 23,
            'event_type' => 'sync',
            'broker_timestamp_ms' => 1715762222333,
            'account' => ['balance' => 3200],
            'positions' => [
                ['ticket' => 'POS-100', 'symbol' => 'EURUSD'],
            ],
        ];

        $response = $this->postJson(route('webhook.mt5'), $payload, [
            'X-Webhook-Token' => $portfolio->webhook_token,
        ]);

        $response->assertOk();

        $payloadId = $response->json('payload_id');
        $uniqueKey = "mt5_payload_{$portfolio->id}_{$payloadId}";
        $mainKey = "mt5_payload_{$portfolio->id}";
        $latestKey = "mt5_latest_ingested_payload_id_{$portfolio->id}";

        $this->assertSame($payloadId, Cache::get($latestKey));
        $this->assertSame($payload, Cache::get($uniqueKey)['payload']);
        $this->assertSame($payload, Cache::get($mainKey)['payload']);
    }

    public function test_webhook_dispatches_price_broadcast_when_symbols_are_present(): void
    {
        Queue::fake();
        Event::fake([MT5DataStreamed::class]);

        $portfolio = $this->makePortfolio('prices-webhook-token-1234567890123');

        $response = $this->postJson(route('webhook.mt5'), [
            'broker_sequence' => 29,
            'broker_timestamp_ms' => 1715763333444,
            'symbols' => [
                [
                    'symbol' => 'EURUSD',
                    'bid' => 1.085,
                    'ask' => 1.086,
                ],
            ],
        ], [
            'X-Webhook-Token' => $portfolio->webhook_token,
        ]);

        $response->assertOk();

        Event::assertDispatched(MT5DataStreamed::class, function (MT5DataStreamed $event) use ($portfolio) {
            $channels = $event->broadcastOn();
            $data = $event->broadcastWith();

            return $event->broadcastAs() === 'mt5.updated'
                && $channels[0]->name === 'private-portfolio-'.$portfolio->id.'-prices'
                && $data['type'] === 'prices'
                && $data['payload']['symbols'][0]['symbol'] === 'EURUSD'
                && $data['payload']['symbols'][0]['bid'] === 1.085
                && $data['payload']['symbols'][0]['ask'] === 1.086
                && $data['payload']['symbols'][0]['price'] === 1.085;
        });
    }

    /**
     * Regression: 'bootstrap_history_batch' is 23 characters and previously caused
     * SQLSTATE[22001] (string data, right truncated) because event_type was VARCHAR(20).
     * This test proves the column now accepts the full value without truncation.
     */
    public function test_bootstrap_history_batch_event_type_can_be_stored(): void
    {
        Queue::fake();

        $portfolio = $this->makePortfolio('bootstrap-batch-token-12345678901');

        $response = $this->postJson(route('webhook.mt5'), [
            'type'            => 'bootstrap_history_batch',
            'broker_sequence' => 42,
            'broker_timestamp_ms' => 1715760000000,
            'session_id'      => 'boot-reg-1',
            'batch_number'    => 1,
            'total_batches'   => 1,
            'is_last'         => true,
            'history'         => [],
        ], [
            'X-Webhook-Token' => $portfolio->webhook_token,
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('mt5_raw_events', [
            'portfolio_id' => $portfolio->id,
            'broker_sequence' => 42,
            'event_type' => 'bootstrap_history_batch',
        ]);
    }

    private function makePortfolio(string $token): Portfolio
    {
        $user = User::factory()->create();

        return Portfolio::factory()->create([
            'user_id' => $user->id,
            'webhook_token' => $token,
        ]);
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('mt5_raw_events');
        Schema::dropIfExists('portfolios');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token', 100)->nullable();
            $table->string('tier')->default('free');
            $table->timestamps();
        });

        Schema::create('portfolios', function (Blueprint $table) {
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

        Schema::create('mt5_raw_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('portfolio_id')->index();
            $table->unsignedBigInteger('broker_sequence');
            // VARCHAR(64) — must fit the longest known event name: 'bootstrap_history_batch' (23 chars)
            $table->string('event_type', 64);
            $table->json('payload');
            $table->unsignedBigInteger('broker_timestamp_ms');
            $table->timestamp('processed_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['portfolio_id', 'broker_sequence'], 'idx_portfolio_sequence');
            $table->index(['processed_at', 'created_at'], 'idx_stale_cleanup');
        });
    }
}
