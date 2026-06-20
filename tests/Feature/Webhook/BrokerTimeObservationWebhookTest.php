<?php

namespace Tests\Feature\Webhook;

use App\Jobs\SyncMT5DataJob;
use App\Models\BrokerTimeObservation;
use App\Models\Portfolio;
use App\Services\MetaTrader\BrokerTimeObservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BrokerTimeObservationWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_records_broker_time_observation_from_nested_payload(): void
    {
        Queue::fake();

        $portfolio = Portfolio::factory()->create([
            'webhook_token' => 'broker-time-observation-000001',
        ]);

        $response = $this->postJson(route('webhook.mt5'), [
            'broker_sequence' => 501,
            'event_type' => 'sync',
            'broker_timestamp_ms' => 1781433296000,
            'account' => [
                'login' => 123456,
                'server' => 'VantageInternational-Live',
                'balance' => 1000,
            ],
            'broker_time' => [
                'server_time' => 1781444096,
                'gmt_time' => 1781433296,
                'server_offset_seconds' => 10800,
                'server_offset_minutes' => 180,
                'server_offset_hours' => 3,
            ],
        ], [
            'X-Webhook-Token' => $portfolio->webhook_token,
        ]);

        $response->assertOk();

        Queue::assertPushed(SyncMT5DataJob::class);

        $this->assertDatabaseHas('broker_time_observations', [
            'portfolio_id' => $portfolio->id,
            'event_type' => 'sync',
            'broker_server' => 'VantageInternational-Live',
            'server_offset_minutes' => 180,
            'broker_timestamp_ms' => 1781433296000,
        ]);

        $observation = BrokerTimeObservation::query()->where('portfolio_id', $portfolio->id)->firstOrFail();

        $this->assertSame('1781444096', $observation->server_time_raw);
        $this->assertSame('1781433296', $observation->gmt_time_raw);
        $this->assertSame(180, $observation->server_offset_minutes);
    }

    public function test_webhook_does_not_require_broker_time_observation_payload(): void
    {
        Queue::fake();

        $portfolio = Portfolio::factory()->create([
            'webhook_token' => 'legacy-payload-token-0000000001',
        ]);

        $response = $this->postJson(route('webhook.mt5'), [
            'broker_sequence' => 502,
            'event_type' => 'sync',
            'broker_timestamp_ms' => 1781433296000,
            'account' => [
                'login' => 123456,
                'server' => 'LegacyBroker-Live',
                'balance' => 1000,
            ],
        ], [
            'X-Webhook-Token' => $portfolio->webhook_token,
        ]);

        $response->assertOk();

        Queue::assertPushed(SyncMT5DataJob::class);
        $this->assertDatabaseCount('broker_time_observations', 0);
    }

    public function test_latest_summary_marks_fixed_offset_profile_as_matched(): void
    {
        $portfolio = Portfolio::factory()->create([
            'broker_timezone_mode' => 'fixed_offset',
            'broker_timezone' => 3,
            'broker_timezone_offset' => 3,
        ]);

        BrokerTimeObservation::create([
            'portfolio_id' => $portfolio->id,
            'observed_at_utc' => Carbon::parse('2026-06-14 12:00:00', 'UTC'),
            'source' => 'mt5_ea',
            'event_type' => 'sync',
            'broker_server' => 'FixedBroker-Live',
            'server_offset_minutes' => 180,
        ]);

        $summary = app(BrokerTimeObservationService::class)->latestSummaryForPortfolio($portfolio);

        $this->assertTrue($summary['available']);
        $this->assertSame('matched', $summary['status']);
        $this->assertSame('UTC+3', $summary['observed_offset_label']);
        $this->assertSame('UTC+3', $summary['expected_offset_label']);
        $this->assertSame([], $summary['suggested_actions']);
    }

    public function test_latest_summary_marks_fixed_offset_profile_as_mismatched(): void
    {
        $portfolio = Portfolio::factory()->create([
            'broker_timezone_mode' => 'fixed_offset',
            'broker_timezone' => 2,
            'broker_timezone_offset' => 2,
        ]);

        BrokerTimeObservation::create([
            'portfolio_id' => $portfolio->id,
            'observed_at_utc' => Carbon::parse('2026-06-14 12:00:00', 'UTC'),
            'source' => 'mt5_ea',
            'event_type' => 'sync',
            'broker_server' => 'UnexpectedDstBroker-Live',
            'server_offset_minutes' => 180,
        ]);

        $summary = app(BrokerTimeObservationService::class)->latestSummaryForPortfolio($portfolio);

        $this->assertTrue($summary['available']);
        $this->assertSame('mismatched', $summary['status']);
        $this->assertSame('UTC+3', $summary['observed_offset_label']);
        $this->assertSame('UTC+2', $summary['expected_offset_label']);
        $this->assertSame('switch_new_york_close', $summary['suggested_actions'][0]['type']);
        $this->assertSame('set_fixed_offset', $summary['suggested_actions'][1]['type']);
        $this->assertSame(3, $summary['suggested_actions'][1]['broker_timezone_offset']);
    }

    public function test_latest_summary_matches_new_york_close_during_dst(): void
    {
        $portfolio = Portfolio::factory()->create([
            'broker_timezone_mode' => 'new_york_close',
            'broker_timezone' => 2,
            'broker_timezone_offset' => 2,
        ]);

        BrokerTimeObservation::create([
            'portfolio_id' => $portfolio->id,
            'observed_at_utc' => Carbon::parse('2026-06-14 12:00:00', 'UTC'),
            'source' => 'mt5_ea',
            'event_type' => 'sync',
            'broker_server' => 'VantageInternational-Live',
            'server_offset_minutes' => 180,
        ]);

        $summary = app(BrokerTimeObservationService::class)->latestSummaryForPortfolio($portfolio);

        $this->assertTrue($summary['available']);
        $this->assertSame('matched', $summary['status']);
        $this->assertSame('UTC+3', $summary['observed_offset_label']);
        $this->assertSame('UTC+3', $summary['expected_offset_label']);
        $this->assertSame('new_york_close', $summary['portfolio_timezone_mode']);
        $this->assertSame([], $summary['suggested_actions']);
    }

    public function test_latest_summary_includes_recent_observations_latest_first(): void
    {
        $portfolio = Portfolio::factory()->create([
            'broker_timezone_mode' => 'new_york_close',
            'broker_timezone' => 2,
            'broker_timezone_offset' => 2,
        ]);

        BrokerTimeObservation::create([
            'portfolio_id' => $portfolio->id,
            'observed_at_utc' => Carbon::parse('2026-01-14 12:00:00', 'UTC'),
            'source' => 'mt5_ea',
            'event_type' => 'bootstrap',
            'broker_server' => 'VantageInternational-Live',
            'server_offset_minutes' => 120,
        ]);

        BrokerTimeObservation::create([
            'portfolio_id' => $portfolio->id,
            'observed_at_utc' => Carbon::parse('2026-06-14 12:00:00', 'UTC'),
            'source' => 'mt5_ea',
            'event_type' => 'sync',
            'broker_server' => 'VantageInternational-Live',
            'server_offset_minutes' => 180,
        ]);

        $summary = app(BrokerTimeObservationService::class)->latestSummaryForPortfolio($portfolio);

        $this->assertCount(2, $summary['recent_observations']);
        $this->assertSame('sync', $summary['recent_observations'][0]['event_type']);
        $this->assertSame('UTC+3', $summary['recent_observations'][0]['observed_offset_label']);
        $this->assertSame('matched', $summary['recent_observations'][0]['status']);
        $this->assertSame('bootstrap', $summary['recent_observations'][1]['event_type']);
        $this->assertSame('UTC+2', $summary['recent_observations'][1]['observed_offset_label']);
        $this->assertSame('matched', $summary['recent_observations'][1]['status']);
    }
}
