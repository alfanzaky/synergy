<?php

namespace Tests\Feature;

use App\Events\MT5DataStreamed;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MT5DataStreamedBroadcastTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret',
            'broadcasting.connections.pusher.app_id' => 'test-app',
            'broadcasting.connections.pusher.options.cluster' => 'mt1',
            'broadcasting.connections.pusher.options.host' => '127.0.0.1',
            'broadcasting.connections.pusher.options.port' => 6001,
            'broadcasting.connections.pusher.options.scheme' => 'http',
            'broadcasting.connections.pusher.options.useTLS' => false,
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createTestSchema();

        Broadcast::getFacadeRoot()->forgetDrivers();
        require base_path('routes/channels.php');
    }

    public function test_event_uses_current_broadcast_queue_and_name(): void
    {
        $event = new MT5DataStreamed(5, 'account', ['balance' => 1000]);

        $this->assertSame('broadcast', $event->broadcastQueue);
        $this->assertSame('mt5.updated', $event->broadcastAs());
    }

    public function test_event_broadcast_contract_matches_supported_mt5_types(): void
    {
        $cases = [
            'prices' => [
                'channel' => 'private-portfolio-99-prices',
                'payload' => [
                    'symbols' => [
                        [
                            'symbol' => 'EURUSD',
                            'bid' => 1.085,
                            'ask' => 1.086,
                            'price' => 1.085,
                        ],
                    ],
                    'broker_sequence' => 10,
                    'broker_timestamp_ms' => 1715763333444,
                ],
            ],
            'account' => [
                'channel' => 'private-portfolio-99-account',
                'payload' => [
                    'balance' => 5000.25,
                    'credit' => 50.0,
                    'equity' => 5100.25,
                    'profit' => 100.0,
                    'margin' => 250.5,
                    'free_margin' => 4849.75,
                    'currency' => 'USD',
                    'connected' => true,
                    'broker_sequence' => 11,
                    'broker_timestamp_ms' => 1715764444555,
                ],
            ],
            'trades' => [
                'channel' => 'private-portfolio-99-trades',
                'payload' => [
                    'positions' => [
                        [
                            'ticket' => 'POS-100',
                            'symbol' => 'XAUUSD',
                            'type' => 'buy',
                            'volume' => 0.1,
                            'price_open' => 2345.5,
                            'price_current' => 2350.0,
                            'sl' => 2330.0,
                            'tp' => 2380.0,
                            'profit' => 45.5,
                            'time_open' => 1715765555,
                        ],
                    ],
                    'broker_sequence' => 12,
                    'broker_timestamp_ms' => 1715765555666,
                ],
            ],
        ];

        foreach ($cases as $type => $case) {
            $event = new MT5DataStreamed(99, $type, $case['payload']);
            $channels = $event->broadcastOn();
            $data = $event->broadcastWith();

            // useMt5.js currently listens on private(`portfolio-{id}-{type}`) with .mt5.updated.
            $this->assertCount(1, $channels, "Unexpected channel count for type [$type].");
            $this->assertInstanceOf(PrivateChannel::class, $channels[0], "Unexpected channel class for type [$type].");
            $this->assertSame($case['channel'], $channels[0]->name, "Unexpected channel name for type [$type].");
            $this->assertSame(['type', 'payload'], array_keys($data), "Unexpected payload keys for type [$type].");
            $this->assertSame($type, $data['type'], "Unexpected type value for [$type].");
            $this->assertSame($case['payload'], $data['payload'], "Unexpected payload for type [$type].");
        }
    }

    public function test_owner_can_authorize_partitioned_and_snapshot_portfolio_channels(): void
    {
        $owner = User::factory()->create();
        $portfolio = Portfolio::factory()->for($owner)->create();

        foreach ($this->channelNamesFor($portfolio) as $channelName) {
            $response = $this->actingAs($owner)->get('/broadcasting/auth?'.http_build_query([
                'channel_name' => $channelName,
                'socket_id' => '1234.5678',
            ]));

            $this->assertSame(
                200,
                $response->status(),
                "Owner should authorize channel [{$channelName}] but got status {$response->status()} with body: {$response->getContent()}"
            );
            $this->assertStringContainsString('auth', $response->getContent());
        }
    }

    public function test_non_owner_cannot_authorize_partitioned_and_snapshot_portfolio_channels(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $portfolio = Portfolio::factory()->for($owner)->create();

        foreach ($this->channelNamesFor($portfolio) as $channelName) {
            $response = $this->actingAs($intruder)->get('/broadcasting/auth?'.http_build_query([
                'channel_name' => $channelName,
                'socket_id' => '1234.5678',
            ]));

            $response->assertForbidden();
        }
    }

    /**
     * @return string[]
     */
    private function channelNamesFor(Portfolio $portfolio): array
    {
        return [
            "private-portfolio-{$portfolio->id}-prices",
            "private-portfolio-{$portfolio->id}-account",
            "private-portfolio-{$portfolio->id}-trades",
            "private-portfolio-{$portfolio->id}",
        ];
    }

    private function createTestSchema(): void
    {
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
    }
}
